<?php

namespace Tests\Feature\Loyalty;

use App\Enums\LoyaltyEntryType;
use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Filament\Pages\Settings\LoyaltySettings;
use App\Livewire\Checkout;
use App\Livewire\OrderTracker;
use App\Models\Customer;
use App\Models\LoyaltyEntry;
use App\Models\LoyaltyReward;
use App\Models\LoyaltySettingChange;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Shop\Cart;
use App\Shop\CustomerSession;
use App\Shop\Loyalty\Points;
use App\Shop\Loyalty\Redeem;
use App\Shop\PlaceOrder;
use App\Shop\SalesReport;
use App\Shop\ShopSettings;
use App\Shop\TableSession;
use Database\Seeders\SalesUnitSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * «تبديل النقاط»: points become a discount on the items, never cash. The value way and the steps way, the limits,
 * one points discount or one reward per order, never a fee, never below zero, reserve / spend / return once, new
 * points only on what is paid for the items, the snapshot on the order, the permission and the settings log.
 */
class PointsRedeemTest extends TestCase
{
    use RefreshDatabase;

    private Customer $customer;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        ShopSettings::setMany([
            'loyalty.enabled' => true, 'loyalty.earn.amount' => 5, 'loyalty.earn.points' => 1,
            'loyalty.redeem.enabled' => true, 'loyalty.redeem.mode' => 'value',
            'loyalty.redeem.value.points' => 1, 'loyalty.redeem.value.jod' => 0.25,
        ]);
        $this->customer = Customer::factory()->create();
        $this->owner = User::factory()->owner()->create(['manage_loyalty' => true]);
    }

    private function give(int $points): void
    {
        Points::adjust($this->customer, $points, 'Test', $this->owner, (string) Str::uuid());
    }

    private function place(float $amount, ?array $redeem = ['points' => 0], OrderChannel $channel = OrderChannel::Pickup, ?LoyaltyReward $reward = null, ?TableSession $session = null): Order
    {
        $product = Product::factory()->create(['price' => $amount]);
        app(Cart::class)->clear();
        app(Cart::class)->add($product->id, 1);

        return app(PlaceOrder::class)
            ->handle($this->customer, $channel, PaymentMethod::Cash, session: $session, reward: $reward, redeem: $redeem)
            ->fresh('lines');
    }

    private function complete(Order $order): void
    {
        foreach ([OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Ready, OrderStatus::Completed] as $status) {
            $order->moveTo($status, $this->owner);
        }
    }

    private function steps(array $steps): void
    {
        ShopSettings::setMany(['loyalty.redeem.mode' => 'steps', 'loyalty.redeem.steps' => $steps]);
    }

    public function test_20_points_at_0250_on_a_12_jod_order(): void
    {
        $this->give(20);
        $order = $this->place(12);

        $this->assertSame(20, $order->points_redeemed);
        $this->assertEquals(5.0, $order->points_discount);
        $this->assertEquals(7.0, $order->total);
        $this->assertEquals(5.0, $order->discount);
        $this->assertSame(0, Points::balance($this->customer));
        // New points only on what is paid for the items: 7.00 → 1 point
        $this->assertSame(1, $order->loyalty_points);
        $this->assertEquals(['mode' => 'value', 'value_points' => 1, 'value_fils' => 250], $order->points_redeem);
    }

    public function test_20_points_at_0250_on_a_3_jod_order_uses_12_and_keeps_8(): void
    {
        $this->give(20);
        $order = $this->place(3);

        $this->assertSame(12, $order->points_redeemed);
        $this->assertEquals(3.0, $order->points_discount);
        $this->assertEquals(0.0, $order->total);
        $this->assertSame(8, Points::balance($this->customer));
    }

    public function test_10_points_at_0500(): void
    {
        ShopSettings::set('loyalty.redeem.value.jod', 0.5);
        $this->give(10);

        $order = $this->place(12);

        $this->assertEquals(5.0, $order->points_discount);
        $this->assertEquals(7.0, $order->total);
    }

    public function test_a_number_of_points_the_customer_picks(): void
    {
        $this->give(20);
        $order = $this->place(12, ['points' => 8]);

        $this->assertSame(8, $order->points_redeemed);
        $this->assertEquals(2.0, $order->points_discount);
        $this->assertSame(12, Points::balance($this->customer));
    }

    public function test_a_fixed_step_and_a_percentage_step_with_its_largest_discount(): void
    {
        $this->steps([
            ['points' => 20, 'kind' => 'amount', 'amount' => 2],
            ['points' => 40, 'kind' => 'percent', 'percent' => 20, 'max' => 3],
        ]);
        $this->give(60);

        $fixed = $this->place(12, ['step' => 20]);
        $this->assertEquals(2.0, $fixed->points_discount);
        $this->assertSame(20, $fixed->points_redeemed);

        // 20 % of 30.00 is 6.00, the step's largest discount is 3.00
        $percent = $this->place(30, ['step' => 40]);
        $this->assertEquals(3.0, $percent->points_discount);
        $this->assertEquals(27.0, $percent->total);
        $this->assertSame(0, Points::balance($this->customer));
        $this->assertSame('percent', $percent->points_redeem['step']['kind']);

        // 20 % of 10.00 is 2.00, under the largest discount
        $this->give(40);
        $this->assertEquals(2.0, $this->place(10, ['step' => 40])->points_discount);
    }

    public function test_not_enough_points(): void
    {
        $this->steps([['points' => 20, 'kind' => 'amount', 'amount' => 2]]);
        $this->give(15);

        try {
            $this->place(12, ['step' => 20]);
            $this->fail('A step not reached was used.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('points', $e->errors());
        }

        ShopSettings::set('loyalty.redeem.mode', 'value');
        $this->expectException(ValidationException::class);
        $this->place(12, ['points' => 16]);
    }

    public function test_both_limits(): void
    {
        ShopSettings::setMany(['loyalty.redeem.min_points' => 10, 'loyalty.redeem.max_share' => 50]);
        $this->give(8);

        try {
            $this->place(12);
            $this->fail('Fewer points than the minimum were used.');
        } catch (ValidationException) {
        }

        // 50 % of 8.00 = 4.00: 16 of 20 points are used, 4 stay
        $this->give(12);
        $order = $this->place(8);
        $this->assertEquals(4.0, $order->points_discount);
        $this->assertSame(16, $order->points_redeemed);
        $this->assertSame(4, Points::balance($this->customer));
    }

    public function test_switching_between_the_two_ways_keeps_the_other_ones_settings(): void
    {
        $this->actingAs($this->owner);
        $this->steps([['points' => 20, 'kind' => 'amount', 'amount' => 2]]);

        Livewire::test(LoyaltySettings::class)
            ->set('data.loyalty.redeem.mode', 'value')
            ->assertDontSee(__('loyalty.admin.add_step'))
            ->set('data.loyalty.redeem.value.jod', 0.4)
            ->assertSee('20 نقطة = خصم 8.00 د.أ')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('value', config('shop.loyalty.redeem.mode'));
        $this->assertEquals(0.4, config('shop.loyalty.redeem.value.jod'));
        $this->assertSame(20, config('shop.loyalty.redeem.steps')[0]['points'], 'The steps are kept while the value way is on.');

        Livewire::test(LoyaltySettings::class)->set('data.loyalty.redeem.mode', 'steps')->call('save')->assertHasNoErrors();
        $this->assertEquals(0.4, config('shop.loyalty.redeem.value.jod'), 'The value is kept while the steps way is on.');

        // Recorded in the loyalty log with who and what
        $change = LoyaltySettingChange::latest('id')->first();
        $this->assertSame($this->owner->id, $change->user_id);
        $this->assertSame('admin', $change->source);
        $this->assertEquals(['key' => 'loyalty.redeem.mode', 'from' => 'value', 'to' => 'steps'], $change->changes[0]);
    }

    public function test_the_cost_shows_per_100_jod_and_warns_above_10_percent(): void
    {
        $costs = LoyaltySettings::costs(['loyalty.earn.amount' => 5, 'loyalty.earn.points' => 1, 'loyalty.redeem.mode' => 'value', 'loyalty.redeem.value.points' => 1, 'loyalty.redeem.value.jod' => 0.25], 'ar');
        $this->assertSame('كل 100 دينار مشتريات بترجع للزبون بقيمة 5.00 دينار (5%)', $costs[0]['text']);
        $this->assertFalse($costs[0]['warn']);

        $steps = LoyaltySettings::costs(['loyalty.earn.amount' => 5, 'loyalty.earn.points' => 1, 'loyalty.redeem.mode' => 'steps', 'loyalty.redeem.steps' => [
            ['points' => 20, 'kind' => 'amount', 'amount' => 2],
            ['points' => 40, 'kind' => 'amount', 'amount' => 25],
        ]], 'ar');
        $this->assertCount(2, $steps);
        $this->assertStringContainsString('2.00 دينار (2%)', $steps[0]['text']);
        $this->assertTrue($steps[1]['warn'], '40 points = 25 JOD gives 12.50 JOD back per 100 JOD: above 10 %.');
    }

    public function test_a_reward_still_works_and_cannot_join_a_points_discount(): void
    {
        $this->give(30);
        $reward = LoyaltyReward::factory()->create(['points' => 10, 'discount_fils' => 1000]);

        $order = $this->place(12, null, reward: $reward);
        $this->assertEquals(1.0, $order->reward_value);
        $this->assertSame(0, $order->points_redeemed);
        $this->assertSame(20, Points::balance($this->customer));

        try {
            $this->place(12, ['points' => 0], reward: $reward);
            $this->fail('A reward and points were used together.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('points', $e->errors());
        }

        ShopSettings::set('loyalty.rewards_enabled', false);
        $this->expectException(ValidationException::class);
        $this->place(12, null, reward: $reward);
    }

    public function test_a_table_order_never_discounts_the_per_person_fee(): void
    {
        $this->seed(SalesUnitSeeder::class);
        $this->get('/?table=TABLE%207&source=qr');
        $this->postJson('/table/people', ['people' => 3])->assertOk();
        $this->give(20);

        // 3.00 of items + 1.50 per-person fee: points take the 3.00 only
        $order = $this->place(3, channel: OrderChannel::Table, session: TableSession::current());

        $this->assertEquals(3.0, $order->points_discount);
        $this->assertEquals(1.5, $order->total);
        $this->assertSame(8, Points::balance($this->customer));
    }

    public function test_cancelling_before_acceptance_before_completion_and_after_completion(): void
    {
        $this->give(60);

        // The customer cancels before acceptance: the points come back once
        $own = $this->place(12, ['points' => 20]);
        $this->assertSame(40, Points::balance($this->customer));
        CustomerSession::signIn($this->customer->name, $this->customer->phone);
        Livewire::test(OrderTracker::class, ['order' => $own])->call('cancel');
        $this->assertSame(60, Points::balance($this->customer));

        // The shop cancels while preparing
        $preparing = $this->place(12, ['points' => 20]);
        $preparing->moveTo(OrderStatus::Confirmed, $this->owner);
        $preparing->moveTo(OrderStatus::Processing, $this->owner);
        $preparing->moveTo(OrderStatus::Cancelled, $this->owner, 'Out of milk');
        $this->assertSame(60, Points::balance($this->customer));

        // Completed, then cancelled later (not reachable from the screens today): the spent points come back once
        $done = $this->place(12, ['points' => 20]);
        $this->complete($done);
        $this->assertSame(41, Points::balance($this->customer)); // 60 − 20 + 1 earned
        Points::orderMoved($done->fresh(), OrderStatus::Completed, OrderStatus::Cancelled);
        Points::orderMoved($done->fresh(), OrderStatus::Completed, OrderStatus::Cancelled);
        $this->assertSame(60, Points::balance($this->customer));
        $this->assertSame(3, LoyaltyEntry::where('type', LoyaltyEntryType::Release)->count());
    }

    public function test_two_orders_cannot_use_the_same_points_and_a_repeated_request_counts_once(): void
    {
        $this->give(20);
        $order = $this->place(12);

        try {
            $this->place(12);
            $this->fail('The same points were used twice.');
        } catch (ValidationException) {
        }

        Points::reserve($order, 20);
        Points::reserve($order, 20);
        $this->assertSame(1, LoyaltyEntry::where('type', LoyaltyEntryType::Reserve)->count());
        $this->assertSame(0, Points::balance($this->customer));
    }

    public function test_a_changed_value_leaves_an_old_order_as_it_was(): void
    {
        $this->give(40);
        $old = $this->place(12, ['points' => 20]);

        ShopSettings::set('loyalty.redeem.value.jod', 0.1);
        $new = $this->place(12, ['points' => 20]);

        $this->assertEquals(5.0, $old->fresh()->points_discount);
        $this->assertSame(250, $old->fresh()->points_redeem['value_fils']);
        $this->assertEquals(2.0, $new->points_discount);

        $this->complete($old);
        $this->assertEquals(5.0, $old->fresh()->points_discount);
    }

    public function test_orders_without_points_keep_exactly_the_same_totals(): void
    {
        $this->give(20);
        $order = $this->place(12, null);

        $this->assertSame(0, $order->points_redeemed);
        $this->assertEquals(12.0, $order->total);
        $this->assertEquals(0.0, $order->discount);
        $this->assertSame(2, $order->loyalty_points);
        $this->assertSame(20, Points::balance($this->customer));

        ShopSettings::set('loyalty.redeem.enabled', false);
        $this->expectException(ValidationException::class);
        $this->place(12);
    }

    public function test_checkout_uses_nothing_until_the_customer_picks_and_shows_the_new_total(): void
    {
        $this->give(20);
        app(Cart::class)->add(Product::factory()->create(['price' => 12])->id, 1);

        Livewire::test(Checkout::class)
            ->set('name', $this->customer->name)->set('phone', $this->customer->phone)->call('signIn')
            ->assertSee(__('loyalty.redeem.use_points'))
            ->assertDontSee(__('loyalty.redeem.invoice_line', ['n' => 20]))
            ->set('usePoints', true)
            ->assertSee(__('loyalty.redeem.invoice_line', ['n' => 20]))
            ->assertSee(__('loyalty.redeem.points_left', ['n' => 0]))
            ->assertSee('7.00')
            ->set('pointsWay', 'some')->set('pointsCount', 4)
            ->assertSee(__('loyalty.redeem.invoice_line', ['n' => 4]))
            ->assertSee(__('loyalty.redeem.points_left', ['n' => 16]));
    }

    public function test_the_receipt_order_page_api_and_report_show_the_points_line(): void
    {
        $this->give(20);
        $order = $this->place(12);
        $line = 'خصم نقاط الولاء (20 نقطة)';

        CustomerSession::signIn($this->customer->name, $this->customer->phone);
        Livewire::test(OrderTracker::class, ['order' => $order])->assertSee($line)->assertSee('−5.00 د.أ');

        $this->actingAs(User::factory()->staff()->create());
        $this->get(route('ops.print', $order))->assertOk()->assertSee($line);

        Sanctum::actingAs($this->owner, ['ops']);
        $this->getJson("/api/v1/orders/{$order->reference}")->assertOk()
            ->assertJsonPath('data.totals.discount', 5)
            ->assertJsonPath('data.totals.points_discount', 5)
            ->assertJsonPath('data.loyalty.redeem.points', 20)
            ->assertJsonPath('data.totals.other_discount', 0);

        $summary = (new SalesReport(Carbon::now()->subDay(), Carbon::now()->addDay()))->summary();
        $this->assertSame(5.0, $summary['points_discounts']);
        $this->assertSame(0.0, $summary['reward_discounts']);
    }

    public function test_the_points_page_says_what_the_balance_gives(): void
    {
        $this->give(20);
        CustomerSession::signIn($this->customer->name, $this->customer->phone);
        $this->get('/points')->assertOk()->assertSee('رصيدك 20 نقطة = خصم 5.00 د.أ');

        $this->steps([['points' => 30, 'kind' => 'amount', 'amount' => 3]]);
        $this->get('/points')->assertSee(__('loyalty.redeem.left', ['n' => 10]));
    }

    public function test_an_account_without_the_permission_by_api_and_admin(): void
    {
        $plain = User::factory()->owner()->create(['manage_loyalty' => false]);

        Sanctum::actingAs($plain, ['ops']);
        $this->putJson('/api/v1/loyalty/settings', ['loyalty' => ['enabled' => true, 'earn' => ['amount' => 5, 'points' => 1], 'include_delivery' => false, 'redeem' => ['enabled' => true]]])->assertForbidden();
        $this->postJson('/api/v1/loyalty/redeem-preview')->assertForbidden();

        Filament::setCurrentPanel('admin');
        $this->actingAs($plain);
        Livewire::test(LoyaltySettings::class)->assertForbidden();
    }

    public function test_the_app_saves_the_settings_and_an_older_build_changes_nothing_else(): void
    {
        Sanctum::actingAs($this->owner, ['ops']);
        $this->putJson('/api/v1/loyalty/settings', ['loyalty' => [
            'enabled' => true, 'earn' => ['amount' => 5, 'points' => 1], 'include_delivery' => false,
            'redeem' => ['enabled' => true, 'mode' => 'steps', 'steps' => [['points' => 40, 'kind' => 'percent', 'percent' => 20, 'max' => 5]], 'min_points' => 10, 'max_share' => null],
        ]])->assertOk()
            ->assertJsonPath('data.loyalty.redeem.mode', 'steps')
            ->assertJsonPath('data.loyalty.redeem.steps.0.max', 5)
            ->assertJsonPath('data.loyalty.redeem.value.jod', 0.25);
        $this->assertSame('app', LoyaltySettingChange::latest('id')->first()->source);

        // A percentage step needs its largest discount
        $this->putJson('/api/v1/loyalty/settings', ['loyalty' => [
            'enabled' => true, 'earn' => ['amount' => 5, 'points' => 1], 'include_delivery' => false,
            'redeem' => ['steps' => [['points' => 40, 'kind' => 'percent', 'percent' => 20]]],
        ]])->assertUnprocessable()->assertJsonValidationErrors('loyalty.redeem.steps.0.max');

        // An older build sends the earning rule only: the points exchange stays as it was
        $this->putJson('/api/v1/loyalty/settings', ['loyalty' => ['enabled' => true, 'earn' => ['amount' => 4, 'points' => 1], 'include_delivery' => false]])->assertOk();
        $this->assertSame('steps', config('shop.loyalty.redeem.mode'));
        $this->assertSame(10, config('shop.loyalty.redeem.min_points'));
        $this->assertTrue(Redeem::enabled());

        $this->getJson('/api/v1/loyalty/adjustments')->assertOk()->assertJsonStructure(['data', 'meta', 'setting_changes']);
        $this->postJson('/api/v1/loyalty/redeem-preview', ['mode' => 'value', 'value_points' => 1, 'value_jod' => 0.25])->assertOk()
            ->assertJsonPath('data.costs.0.warn', false);
    }
}
