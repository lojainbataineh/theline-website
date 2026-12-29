<?php

namespace Tests\Feature\Loyalty;

use App\Enums\LoyaltyEntryType;
use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Customer;
use App\Models\LoyaltyEntry;
use App\Models\LoyaltyReward;
use App\Models\OptionGroup;
use App\Models\OptionValue;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Shop\Cart;
use App\Shop\Loyalty\Points;
use App\Shop\Loyalty\Rule;
use App\Shop\PlaceOrder;
use App\Shop\ShopSettings;
use App\Shop\TableSession;
use Database\Seeders\SalesUnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\TestCase;

/**
 * Loyalty points by amount paid (FEATURE-REVIEW item 13): the rule, full steps in whole fils, pending until completed,
 * nothing for a cancelled order, the reward's reserve / spend / release, and a points record that is only added to.
 */
class LoyaltyPointsTest extends TestCase
{
    use RefreshDatabase;

    private Customer $customer;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        ShopSettings::setMany(['loyalty.enabled' => true, 'loyalty.earn.amount' => 5, 'loyalty.earn.points' => 1]);
        $this->customer = Customer::factory()->create();
        $this->owner = User::factory()->owner()->create();
    }

    public function test_full_steps_only_in_whole_fils(): void
    {
        $rule = Rule::current();

        $this->assertSame(1, $rule->pointsFor(5000));
        $this->assertSame(2, $rule->pointsFor(12500));
        $this->assertSame(0, $rule->pointsFor(4500));
        $this->assertSame(6, $rule->pointsFor(30000));
        // 0.1 + 0.2 in floats is 0.30000000000000004: in fils it is exactly 300
        $this->assertSame(1, (new Rule(300, 1, false))->pointsFor(100 + 200));
    }

    public function test_an_order_saves_its_points_and_rule_and_they_are_pending(): void
    {
        $order = $this->place(12.5);

        $this->assertSame(2, $order->loyalty_points);
        $this->assertEquals(['amount_fils' => 5000, 'points' => 1, 'include_delivery' => false], $order->loyalty_rule);
        $this->assertSame(0, Points::balance($this->customer));
        $this->assertSame(2, Points::pending($this->customer));

        // A later rule change never touches the saved order
        ShopSettings::set('loyalty.earn.points', 10);
        $this->complete($order);
        $this->assertSame(2, Points::balance($this->customer));
        $this->assertSame(0, Points::pending($this->customer));
    }

    public function test_a_table_order_earns_the_same_way_and_the_per_person_fee_never_counts(): void
    {
        $this->seed(SalesUnitSeeder::class);
        $this->get('/?table=TABLE%207&source=qr');
        $this->postJson('/table/people', ['people' => 3])->assertOk();

        // 4.50 of items + 1.50 per-person fee = 6.00 paid, but only the 4.50 counts
        $order = $this->place(4.5, OrderChannel::Table, session: TableSession::current());

        $this->assertEquals(6.0, $order->total);
        $this->assertSame(0, $order->loyalty_points);

        // The JOD reward never takes the per-person fee off
        $this->give(10);
        $reward = LoyaltyReward::factory()->create(['points' => 10, 'discount_fils' => 9000]);
        $order = $this->place(3.0, OrderChannel::Table, $reward, session: TableSession::current());
        $this->assertEquals(3.0, $order->discount);
        $this->assertEquals(1.5, $order->total);
    }

    public function test_the_offer_price_is_what_counts(): void
    {
        $product = Product::factory()->create(['price' => 6.0, 'sale_price' => 4.5]);
        app(Cart::class)->add($product->id, 1);
        $order = app(PlaceOrder::class)->handle($this->customer, OrderChannel::Pickup, PaymentMethod::Cash);

        $this->assertSame(0, $order->loyalty_points);
    }

    public function test_a_cancelled_order_earns_nothing_also_when_the_customer_cancels(): void
    {
        $order = $this->place(10);
        $this->assertTrue($order->cancelByCustomer());

        $this->assertSame(0, Points::balance($this->customer));
        $this->assertSame(0, Points::pending($this->customer));
        $this->assertSame(0, LoyaltyEntry::count());
    }

    public function test_a_completed_order_cancelled_later_gives_its_points_back_once(): void
    {
        $order = $this->place(10);
        $this->complete($order);
        $this->assertSame(2, Points::balance($this->customer));

        Points::orderMoved($order, OrderStatus::Completed, OrderStatus::Cancelled);
        Points::orderMoved($order, OrderStatus::Completed, OrderStatus::Cancelled);

        $this->assertSame(0, Points::balance($this->customer));
        $this->assertSame(1, LoyaltyEntry::where('type', LoyaltyEntryType::Reverse)->count());
    }

    public function test_completing_twice_earns_once(): void
    {
        $order = $this->place(10);
        $this->complete($order);
        Points::orderMoved($order, OrderStatus::Ready, OrderStatus::Completed);

        $this->assertSame(2, Points::balance($this->customer));
    }

    public function test_when_the_system_is_off_orders_carry_no_points(): void
    {
        ShopSettings::set('loyalty.enabled', false);
        $order = $this->place(30);
        $this->complete($order);

        $this->assertNull($order->loyalty_points);
        $this->assertFalse($order->hasLoyalty());
        $this->assertSame(0, Points::balance($this->customer));
    }

    public function test_a_discount_reward_is_reserved_spent_and_never_makes_the_total_negative(): void
    {
        $this->give(20);
        $reward = LoyaltyReward::factory()->create(['points' => 10, 'discount_fils' => 5000]);

        $order = $this->place(3.0, reward: $reward);

        // 3.00 of items: the 5 JOD discount stops at 3.00 and gives no cash back
        $this->assertEquals(3.0, $order->discount);
        $this->assertEquals(0.0, $order->total);
        $this->assertEquals(3.0, $order->reward_value);
        $this->assertSame(0, $order->loyalty_points);
        $this->assertSame(10, Points::balance($this->customer));

        $this->complete($order);
        $this->assertSame(10, Points::balance($this->customer));
        $this->assertTrue(LoyaltyEntry::where('key', "spend:order:{$order->id}")->exists());
    }

    public function test_a_cancelled_order_returns_the_reserved_points_once(): void
    {
        $this->give(10);
        $reward = LoyaltyReward::factory()->create(['points' => 10]);
        $order = $this->place(5.0, reward: $reward);
        $this->assertSame(0, Points::balance($this->customer));

        $order->moveTo(OrderStatus::Cancelled, $this->owner, 'Test');
        Points::orderMoved($order, OrderStatus::Pending, OrderStatus::Cancelled);

        $this->assertSame(10, Points::balance($this->customer));
        $this->assertSame(1, LoyaltyEntry::where('type', LoyaltyEntryType::Release)->count());
    }

    public function test_two_orders_cannot_spend_the_same_points(): void
    {
        $this->give(10);
        $reward = LoyaltyReward::factory()->create(['points' => 10]);
        $this->place(5.0, reward: $reward);

        $this->expectException(ValidationException::class);
        $this->place(5.0, reward: $reward);
    }

    public function test_the_per_customer_limit_and_the_end_date(): void
    {
        $this->give(50);
        $limited = LoyaltyReward::factory()->create(['points' => 5, 'per_customer_limit' => 1]);
        $this->place(5.0, reward: $limited);

        try {
            $this->place(5.0, reward: $limited);
            $this->fail('The limit was not applied.');
        } catch (ValidationException $e) {
            $this->assertSame(__('loyalty.why.limit'), $e->errors()['reward'][0]);
        }

        $ended = LoyaltyReward::factory()->create(['points' => 5, 'ends_on' => today()->subDay()]);
        $this->expectException(ValidationException::class);
        $this->place(5.0, reward: $ended);
    }

    public function test_a_free_item_is_a_line_at_zero_with_its_required_options(): void
    {
        $this->give(10);
        $coffee = Product::factory()->create(['price' => 2.5, 'stock_qty' => 1]);
        $group = OptionGroup::factory()->required()->create(['product_id' => $coffee->id]);
        $sugar = OptionValue::factory()->create(['option_group_id' => $group->id, 'price' => 0]);
        $reward = LoyaltyReward::factory()->freeItem($coffee)->create(['points' => 10]);

        try {
            $this->place(5.0, reward: $reward);
            $this->fail('The required option was not asked.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey("rewardOptions.{$group->id}", $e->errors());
        }

        $order = $this->place(5.0, reward: $reward, values: [$sugar->id]);
        $line = $order->lines->firstWhere('reward', true);

        $this->assertEquals(0, $line->total);
        $this->assertEquals(2.5, $line->list_price);
        $this->assertEquals(2.5, $order->reward_value);
        $this->assertEquals(5.0, $order->total);
        $this->assertSame(1, $order->loyalty_points);
    }

    public function test_a_free_item_must_be_listed_and_in_stock(): void
    {
        $this->give(10);
        $coffee = Product::factory()->create(['stock_qty' => 1]);
        $reward = LoyaltyReward::factory()->freeItem($coffee)->create(['points' => 10]);

        // One left and it is already in the cart
        app(Cart::class)->add($coffee->id, 1);
        $this->expectException(ValidationException::class);
        app(PlaceOrder::class)->handle($this->customer, OrderChannel::Pickup, PaymentMethod::Cash, reward: $reward);
    }

    public function test_manual_changes_need_a_reason_never_go_below_zero_and_count_once(): void
    {
        $key = (string) Str::uuid();
        Points::adjust($this->customer, 5, 'Welcome gift', $this->owner, $key);
        Points::adjust($this->customer, 5, 'Welcome gift', $this->owner, $key);
        $this->assertSame(5, Points::balance($this->customer));

        $this->expectException(ValidationException::class);
        Points::adjust($this->customer, -6, 'Too much', $this->owner, (string) Str::uuid());
    }

    public function test_a_record_row_is_never_edited_or_deleted(): void
    {
        $entry = Points::adjust($this->customer, 5, 'Gift', $this->owner, 'k1');

        $this->expectException(LogicException::class);
        $entry->update(['points' => 500]);
    }

    private function give(int $points): void
    {
        Points::adjust($this->customer, $points, 'Test', $this->owner, (string) Str::uuid());
    }

    /**
     * @param  list<int>  $values
     */
    private function place(float $amount, OrderChannel $channel = OrderChannel::Pickup, ?LoyaltyReward $reward = null, array $values = [], ?TableSession $session = null): Order
    {
        $product = Product::factory()->create(['price' => $amount]);
        app(Cart::class)->clear();
        app(Cart::class)->add($product->id, 1);

        return app(PlaceOrder::class)
            ->handle($this->customer, $channel, PaymentMethod::Cash, session: $session, reward: $reward, rewardValues: $values)
            ->fresh('lines');
    }

    private function complete(Order $order): void
    {
        foreach ([OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Ready, OrderStatus::Completed] as $status) {
            $order->moveTo($status, $this->owner);
        }
    }
}
