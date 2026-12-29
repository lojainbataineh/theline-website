<?php

namespace Tests\Feature;

use App\Enums\ShopState;
use App\Filament\Widgets\ShopStatusControl;
use App\Livewire\Checkout;
use App\Livewire\Ops\Board;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShopStatusChange;
use App\Models\User;
use App\Shop\Cart;
use App\Shop\ShopSettings;
use App\Shop\ShopStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The shop status: open, busy (orders still come in, with an extra wait) and paused (no orders), set from the app,
 * /ops or the web admin by the owner or staff, ending busy by itself, and recorded with who changed it.
 */
class ShopStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_shop_is_open(): void
    {
        $status = ShopStatus::current();

        $this->assertSame(ShopState::Open, $status->state);
        $this->assertTrue(ShopSettings::receivingOrders());
        $this->assertSame(0, $status->extraMinutes);
    }

    public function test_the_receiving_switch_value_is_carried_over(): void
    {
        $migration = require database_path('migrations/2026_12_26_114719_create_shop_status_changes_table.php');

        $migration->down();
        DB::table('shop_settings')->updateOrInsert(['key' => 'receiving_orders'], ['value' => json_encode(false)]);
        $migration->up();

        $this->assertSame(ShopState::Paused, ShopStatus::current()->state);
        $this->assertFalse(DB::table('shop_settings')->where('key', 'receiving_orders')->exists());
        $this->assertSame('migration', ShopStatusChange::latest('id')->first()->source);

        $migration->down();
        $this->assertFalse(json_decode(DB::table('shop_settings')->where('key', 'receiving_orders')->value('value')));
        $migration->up();
        $this->assertSame(ShopState::Paused, ShopStatus::current()->state);
    }

    public function test_busy_takes_orders_with_the_extra_wait_and_ends_by_itself(): void
    {
        $this->freezeSecond();
        $staff = User::factory()->staff()->create();

        $status = ShopStatus::change(ShopState::Busy, $staff, 'ops', 20, 30);

        $this->assertSame(ShopState::Busy, $status->state);
        $this->assertTrue(ShopSettings::receivingOrders());
        $this->assertSame(20, $status->extraMinutes);
        $this->assertSame(30, $status->minutesLeft());

        $this->travel(29)->minutes();
        $this->assertSame(ShopState::Busy, ShopStatus::current()->state);
        $this->assertSame(1, ShopStatus::current()->minutesLeft());

        $this->travel(1)->minutes();
        $this->assertSame(ShopState::Open, ShopStatus::current()->state);
        $this->assertSame(0, ShopStatus::current()->extraMinutes);
    }

    public function test_busy_until_turned_off_does_not_end_by_itself(): void
    {
        ShopStatus::change(ShopState::Busy, null, 'admin', 45);

        $this->travel(2)->days();

        $status = ShopStatus::current();
        $this->assertSame(ShopState::Busy, $status->state);
        $this->assertNull($status->endsAt);
        $this->assertNull($status->minutesLeft());
    }

    public function test_the_storefront_tells_customers_about_the_extra_wait(): void
    {
        $product = Product::factory()->create(['price' => 3.0, 'prep_time_min' => 5]);
        app(Cart::class)->add($product->id, 1);
        ShopStatus::change(ShopState::Busy, null, 'admin', 20, 60);

        $this->get('/menu')->assertOk()->assertSee(__('status.busy_bar', ['n' => 20]))->assertSee('busy_extra\\u0022:20', false);
        $this->get('/checkout')->assertOk()->assertSee(__('status.busy_bar', ['n' => 20]))->assertSee(__('status.busy_note', ['n' => 20]))->assertSee('25 '.__('shop.min'));
        $this->get('/home')->assertOk()->assertDontSee(__('status.busy_bar', ['n' => 20]));

        $this->get('/locale/en');
        $this->get('/menu')->assertSee('We are busy right now: your order may take about 20 minutes longer');

        ShopStatus::change(ShopState::Open, null, 'admin');
        $this->get('/menu')->assertDontSee('class="closed-bar busy-bar"', false)->assertSee('busy_extra\\u0022:0', false);
    }

    public function test_a_busy_order_keeps_the_longer_preparation_time(): void
    {
        $product = Product::factory()->create(['price' => 3.0, 'prep_time_min' => 5]);
        app(Cart::class)->add($product->id, 1);
        ShopStatus::change(ShopState::Busy, null, 'admin', 30, 60);

        $this->signedIn()->set('acceptTerms', true)->call('placeOrder')->assertHasNoErrors();

        $this->assertSame(35, Order::sole()->prep_minutes);
    }

    public function test_checkout_checks_the_status_again_before_saving(): void
    {
        $product = Product::factory()->create(['price' => 3.0, 'prep_time_min' => 5]);
        app(Cart::class)->add($product->id, 1);
        // The terms box is ticked first: each round trip re-reads the status the customer has seen
        $checkout = $this->signedIn()->set('acceptTerms', true);

        ShopStatus::change(ShopState::Busy, null, 'admin', 10, 30);
        $checkout->call('placeOrder')->assertHasErrors('closed')->assertSee('15');
        $this->assertSame(0, Order::count());

        $checkout->call('placeOrder')->assertHasNoErrors();
        $this->assertSame(15, Order::sole()->prep_minutes);
    }

    public function test_checkout_refuses_when_paused_after_the_page_opened(): void
    {
        $product = Product::factory()->create();
        app(Cart::class)->add($product->id, 1);
        $checkout = $this->signedIn();

        ShopStatus::change(ShopState::Paused, null, 'admin');

        $checkout->set('acceptTerms', true)->call('placeOrder')->assertHasErrors('closed');
        $this->assertSame(0, Order::count());
    }

    public function test_both_roles_set_every_status_from_the_app(): void
    {
        foreach ([User::factory()->owner()->create(), User::factory()->staff()->create()] as $user) {
            Sanctum::actingAs($user, ['ops']);

            $this->putJson('/api/v1/settings/status', ['status' => 'busy', 'extra_minutes' => 30, 'duration_minutes' => 120])
                ->assertOk()
                ->assertJsonPath('data.status', 'busy')
                ->assertJsonPath('data.extra_minutes', 30)
                ->assertJsonPath('data.accepts_orders', true)
                ->assertJsonPath('data.changed_by', $user->name)
                ->assertJsonPath('data.ends_at', now()->addMinutes(120)->toIso8601String());

            $this->putJson('/api/v1/settings/status', ['status' => 'paused'])
                ->assertOk()->assertJsonPath('data.status', 'paused')->assertJsonPath('data.accepts_orders', false)->assertJsonPath('data.ends_at', null);

            $this->putJson('/api/v1/settings/status', ['status' => 'open'])->assertOk()->assertJsonPath('data.status', 'open');
        }

        $this->assertSame(6, ShopStatusChange::where('source', 'app')->count());
    }

    public function test_the_app_only_sends_the_offered_choices(): void
    {
        Sanctum::actingAs(User::factory()->staff()->create(), ['ops']);

        $this->putJson('/api/v1/settings/status', ['status' => 'busy'])->assertUnprocessable()->assertJsonValidationErrors('extra_minutes');
        $this->putJson('/api/v1/settings/status', ['status' => 'busy', 'extra_minutes' => 15])->assertUnprocessable();
        $this->putJson('/api/v1/settings/status', ['status' => 'busy', 'extra_minutes' => 10, 'duration_minutes' => 45])->assertUnprocessable()->assertJsonValidationErrors('duration_minutes');
        $this->putJson('/api/v1/settings/status', ['status' => 'closed'])->assertUnprocessable();
        $this->putJson('/api/v1/settings/status', ['status' => 'busy', 'extra_minutes' => 10, 'duration_minutes' => null])->assertOk()->assertJsonPath('data.ends_at', null);

        $this->putJson('/api/v1/settings/status', ['status' => 'open', 'extra_minutes' => 999])->assertOk()->assertJsonPath('data.extra_minutes', 0);
    }

    public function test_the_status_api_is_for_the_team_only(): void
    {
        $this->getJson('/api/v1/settings/status')->assertUnauthorized();
        $this->putJson('/api/v1/settings/status', ['status' => 'paused'])->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create(), ['ops']);
        $this->putJson('/api/v1/settings/status', ['status' => 'paused'])->assertForbidden();
        $this->assertSame(ShopState::Open, ShopStatus::current()->state);
    }

    public function test_older_app_builds_keep_the_receiving_switch(): void
    {
        $staff = User::factory()->staff()->create();
        Sanctum::actingAs($staff, ['ops']);

        $this->putJson('/api/v1/settings/receiving', ['receiving' => false])->assertOk()->assertJson(['receiving' => false]);
        $this->assertSame(ShopState::Paused, ShopStatus::current()->state);
        $this->getJson('/api/v1/live')->assertJsonPath('receiving', false)->assertJsonPath('shop_status.status', 'paused');

        $this->putJson('/api/v1/settings/receiving', ['receiving' => true])->assertJson(['receiving' => true]);
        $this->assertSame(ShopState::Open, ShopStatus::current()->state);

        ShopStatus::change(ShopState::Busy, $staff, 'app', 20);
        $this->getJson('/api/v1/settings/receiving')->assertJson(['receiving' => true]);
        $this->putJson('/api/v1/settings/receiving', ['receiving' => true])->assertJson(['receiving' => true]);
        $this->assertSame(ShopState::Busy, ShopStatus::current()->state);

        $changes = ShopStatusChange::where('source', 'api')->get();
        $this->assertCount(2, $changes);
        $this->assertTrue($changes->every(fn (ShopStatusChange $change): bool => $change->user_id === $staff->id));
    }

    public function test_a_change_on_one_device_shows_on_the_others(): void
    {
        $owner = User::factory()->owner()->create();
        $staff = User::factory()->staff()->create();

        // The owner's phone sets busy...
        Sanctum::actingAs($owner, ['ops']);
        $this->putJson('/api/v1/settings/status', ['status' => 'busy', 'extra_minutes' => 20, 'duration_minutes' => 60])->assertOk();

        // ...the staff phone's next live refresh has it...
        Sanctum::actingAs($staff, ['ops']);
        $this->getJson('/api/v1/live')->assertOk()
            ->assertJsonPath('receiving', true)
            ->assertJsonPath('shop_status.status', 'busy')
            ->assertJsonPath('shop_status.extra_minutes', 20)
            ->assertJsonPath('shop_status.changed_by', $owner->name);

        // ...and so do /ops and the web admin; a pause from /ops reaches the phones and the admin.
        $this->actingAs($staff);
        $board = Livewire::test(Board::class)->assertSee(__('status.busy_label', ['n' => 20]))->assertSee(__('status.left', ['n' => 60]));
        $admin = Livewire::test(ShopStatusControl::class)->assertSee(__('status.busy_label', ['n' => 20]));

        $board->call('pause');

        $this->getJson('/api/v1/live')->assertJsonPath('receiving', false)->assertJsonPath('shop_status.status', 'paused')->assertJsonPath('shop_status.changed_by', $staff->name);
        $admin->call('$refresh')->assertSee(__('status.state_hint.paused'));
        $this->assertSame(ShopState::Paused, ShopStatus::current()->state);
    }

    public function test_ops_sets_busy_with_the_picker(): void
    {
        $this->actingAs(User::factory()->owner()->create());

        Livewire::test(Board::class)
            ->call('openBusy')->assertSet('busyOpen', true)->assertSee(__('status.extra'))
            ->set('busyExtra', 45)->set('busyFor', 'off')
            ->call('saveBusy')->assertHasNoErrors()->assertSet('busyOpen', false)
            ->assertSee(__('status.busy_label', ['n' => 45]))->assertSee(__('status.until_off'));

        Livewire::test(Board::class)->set('busyExtra', 12)->call('saveBusy')->assertHasErrors('busyExtra');
        Livewire::test(Board::class)->set('busyFor', '90')->call('saveBusy')->assertHasErrors('busyFor');

        $this->assertSame(45, ShopStatus::current()->extraMinutes);
        $this->assertSame('ops', ShopStatusChange::latest('id')->first()->source);
    }

    public function test_the_web_admin_controls_the_status_for_both_roles(): void
    {
        foreach ([User::factory()->owner()->create(), User::factory()->staff()->create()] as $user) {
            $this->actingAs($user);
            $this->get('/admin')->assertOk()->assertSeeLivewire(ShopStatusControl::class);

            Livewire::test(ShopStatusControl::class)
                ->call('openBusy')->set('busyExtra', 10)->set('busyFor', '30')->call('saveBusy')->assertHasNoErrors()
                ->assertSee(__('status.busy_label', ['n' => 10]))
                ->call('setOpen')->assertSee(__('status.state_hint.open'))
                ->assertSee($user->name)->assertSee(__('status.source.admin'));
        }

        $this->actingAs(User::factory()->create());
        Livewire::test(ShopStatusControl::class)->call('pause')->assertForbidden();
        $this->assertSame(ShopState::Open, ShopStatus::current()->state);
    }

    public function test_every_change_records_who_where_and_when(): void
    {
        $this->freezeSecond();
        $staff = User::factory()->staff()->create();

        ShopStatus::change(ShopState::Busy, $staff, 'app', 30, 120);

        $change = ShopStatusChange::where('source', 'app')->sole();
        $this->assertSame(ShopState::Busy, $change->status);
        $this->assertSame(30, $change->extra_minutes);
        $this->assertTrue($change->ends_at->equalTo(now()->addHours(2)));
        $this->assertSame($staff->id, $change->user_id);
        $this->assertSame('app', $change->source);
        $this->assertTrue($change->created_at->equalTo(now()));
        $this->assertSame($staff->name, ShopStatus::current()->changedBy);
    }

    private function signedIn(): Testable
    {
        return Livewire::test(Checkout::class)
            ->set('name', 'Test Guest')
            ->set('phone', '0791234567')
            ->call('signIn')
            ->assertSet('step', 2);
    }
}
