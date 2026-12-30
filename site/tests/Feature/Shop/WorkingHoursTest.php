<?php

namespace Tests\Feature\Shop;

use App\Enums\SalesUnitKind;
use App\Enums\ShopState;
use App\Livewire\Checkout;
use App\Livewire\Ops\Board;
use App\Models\Order;
use App\Models\Product;
use App\Models\SalesUnit;
use App\Models\User;
use App\Models\WaiterCall;
use App\Shop\Cart;
use App\Shop\OpeningHours;
use App\Shop\ShopStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Working hours (protocol Step 10, item 10): a weekly schedule in Asia/Amman whose end may run past midnight, a closed
 * day, "stop orders N minutes before closing", the team's pause winning, and the server refusing orders (table QR
 * included) and waiter calls outside the hours while the menu stays open.
 */
class WorkingHoursTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // 09:00–02:00 every day but Friday, which is closed
        config(['shop.hours.days' => array_map(
            fn (string $day): array => ['day' => $day, 'open' => $day !== 'fri', 'from' => '09:00', 'until' => '02:00'],
            OpeningHours::WEEK,
        ), 'shop.hours.stop_before_minutes' => 0]);
    }

    private function at(string $local): void
    {
        $this->travelTo(Carbon::parse($local, 'Asia/Amman'));
    }

    public function test_the_hours_run_past_midnight(): void
    {
        // Wednesday 2026-12-30
        $this->at('2026-12-30 08:59');
        $this->assertFalse(OpeningHours::isOpen());
        $this->at('2026-12-30 09:00');
        $this->assertTrue(OpeningHours::isOpen());
        $this->at('2026-12-31 01:30');
        $this->assertTrue(OpeningHours::isOpen(), "Wednesday's hours run into Thursday morning.");
        $this->at('2026-12-31 02:00');
        $this->assertFalse(OpeningHours::isOpen());
        $this->assertSame('2026-12-31 09:00', OpeningHours::opensAt()->format('Y-m-d H:i'));
    }

    public function test_a_closed_day_stays_closed_but_the_night_before_runs_into_it(): void
    {
        // Friday 2027-01-01 is closed; Thursday's hours still run until 02:00 on Friday
        $this->at('2027-01-01 01:00');
        $this->assertTrue(OpeningHours::isOpen());
        $this->at('2027-01-01 12:00');
        $this->assertFalse(OpeningHours::isOpen());
        $this->assertSame('2027-01-02 09:00', OpeningHours::opensAt()->format('Y-m-d H:i'));
        $this->assertSame(__('hours.opens_tomorrow', ['t' => '9:00 ص'], 'ar'), OpeningHours::opensLabel(null, 'ar'));
    }

    public function test_orders_stop_before_closing(): void
    {
        config(['shop.hours.stop_before_minutes' => 15]);

        $this->at('2026-12-31 01:44');
        $this->assertTrue(ShopStatus::current()->takesOrders());
        $this->at('2026-12-31 01:46');
        $this->assertTrue(OpeningHours::isOpen(), 'The doors are still open.');
        $this->assertSame('hours', ShopStatus::current()->closedBy());
    }

    public function test_the_pause_wins_and_busy_keeps_working_inside_the_hours(): void
    {
        $staff = User::factory()->staff()->create();

        $this->at('2026-12-30 12:00');
        ShopStatus::change(ShopState::Paused, $staff, 'ops');
        $this->assertSame('pause', ShopStatus::current()->closedBy());

        $this->at('2026-12-30 05:00');
        $this->assertSame('pause', ShopStatus::current()->closedBy(), 'The pause wins outside the hours too.');

        $this->at('2026-12-30 12:00');
        ShopStatus::change(ShopState::Busy, $staff, 'ops', 20);
        $this->assertNull(ShopStatus::current()->closedBy());
        $this->assertSame(20, ShopStatus::current()->activeExtraMinutes());
    }

    public function test_outside_the_hours_the_menu_opens_with_a_bar_and_a_table_order_is_refused(): void
    {
        SalesUnit::factory()->create(['kind' => SalesUnitKind::Table, 'number' => 7]);
        $this->at('2026-12-30 05:00');

        $this->get('/menu?table=TABLE%207&source=qr')->assertOk()
            ->assertSee(__('hours.closed_bar', ['when' => __('hours.opens_today', ['t' => '9:00 ص'])]))
            ->assertDontSee('id="waiterBtn"', false);

        app(Cart::class)->add(Product::factory()->create(['price' => 2])->id, 1);
        Livewire::test(Checkout::class)
            ->set('name', 'Night Guest')->set('phone', '0791234567')->call('signIn')
            ->set('acceptTerms', true)->call('placeOrder')
            ->assertHasErrors('closed');

        $this->assertSame(0, Order::count());
    }

    public function test_a_waiter_call_outside_the_hours_is_refused(): void
    {
        SalesUnit::factory()->create(['kind' => SalesUnitKind::Table, 'number' => 7]);
        $this->at('2026-12-30 12:00');
        $this->get('/menu?table=TABLE%207&source=qr');

        $this->at('2026-12-30 05:00');
        $this->getJson('/waiter-calls/status')->assertJson(['policy_allows_waiter' => false]);
        $this->postJson('/waiter-calls', ['note' => 'Hello'])->assertStatus(423);
        $this->assertSame(0, WaiterCall::count());
    }

    public function test_the_team_sees_which_one_closes_the_shop(): void
    {
        $owner = User::factory()->owner()->create();
        $this->at('2026-12-30 05:00');

        Livewire::actingAs($owner)->test(Board::class)->assertSee(__('hours.team.closed_hours'));

        Sanctum::actingAs($owner, ['ops']);
        $this->getJson('/api/v1/live')->assertOk()
            ->assertJsonPath('receiving', true)
            ->assertJsonPath('shop_status.accepts_orders', true)
            ->assertJsonPath('shop_status.takes_orders', false)
            ->assertJsonPath('shop_status.closed_by', 'hours')
            ->assertJsonPath('shop_status.hours_open', false);

        ShopStatus::change(ShopState::Paused, $owner, 'ops');
        $this->getJson('/api/v1/live')->assertJsonPath('shop_status.closed_by', 'pause');
    }

    public function test_the_hours_are_saved_from_the_app_by_the_owner(): void
    {
        Sanctum::actingAs(User::factory()->owner()->create(), ['ops']);
        $days = $this->getJson('/api/v1/settings/hours')->assertOk()->json('data.hours.days');
        $this->assertCount(7, $days);

        $days[6]['open'] = true;
        $days[6]['until'] = '23:30';
        $this->putJson('/api/v1/settings/hours', ['hours' => ['days' => $days, 'stop_before_minutes' => 10]])->assertOk()
            ->assertJsonPath('data.hours.days.6.day', 'fri')
            ->assertJsonPath('data.hours.days.6.until', '23:30')
            ->assertJsonPath('data.hours.stop_before_minutes', 10);

        $days[0]['from'] = '25:00';
        $this->putJson('/api/v1/settings/hours', ['hours' => ['days' => $days, 'stop_before_minutes' => 10]])->assertUnprocessable();

        Sanctum::actingAs(User::factory()->staff()->create(), ['ops']);
        $this->getJson('/api/v1/settings/hours')->assertForbidden();
    }
}
