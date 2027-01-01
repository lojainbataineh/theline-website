<?php

namespace Tests\Feature\Loyalty;

use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Livewire\Checkout;
use App\Models\Customer;
use App\Models\LoyaltyReward;
use App\Models\OptionGroup;
use App\Models\OptionValue;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Shop\Cart;
use App\Shop\Loyalty\Points;
use App\Shop\PlaceOrder;
use App\Shop\ShopSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The customer's side of loyalty points (FEATURE-REVIEW item 13): the earn line, picking a reward at checkout,
 * "My points", the invoice block on the order page and the receipt, and the live toast.
 */
class LoyaltySiteTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        ShopSettings::setMany(['loyalty.enabled' => true, 'loyalty.earn.amount' => 5, 'loyalty.earn.points' => 1]);
        $this->owner = User::factory()->owner()->create();
        app(Cart::class)->add(Product::factory()->create(['price' => 12.5])->id);
    }

    public function test_the_checkout_says_what_the_order_earns_and_a_guest_must_sign_in(): void
    {
        $this->get('/checkout')->assertOk()->assertSee(__('loyalty.earn_guest', ['n' => 2]));

        Livewire::test(Checkout::class)
            ->set('name', 'Test Guest')->set('phone', '0791234567')->call('signIn')
            ->assertSee(__('loyalty.earn_line', ['n' => 2]))
            ->assertSee(__('loyalty.earn_after'));
    }

    public function test_when_off_nothing_about_points_shows(): void
    {
        ShopSettings::set('loyalty.enabled', false);

        $this->get('/checkout')->assertOk()->assertDontSee(__('loyalty.earn_guest', ['n' => 2]))->assertDontSee(__('loyalty.terms_link'));
        $this->get('/orders')->assertDontSee(route('points'), false);
    }

    public function test_a_reward_is_picked_shows_the_new_total_and_is_saved(): void
    {
        $customer = Customer::factory()->create(['phone' => '0791234567']);
        session(['customer_id' => $customer->id]);
        Points::adjust($customer, 15, 'Test', $this->owner, (string) Str::uuid());
        $reward = LoyaltyReward::factory()->create(['points' => 10, 'discount_fils' => 2000, 'name_ar' => 'خصم دينارين']);
        LoyaltyReward::factory()->create(['points' => 50, 'name_ar' => 'مكافأة بعيدة']);

        Livewire::test(Checkout::class)
            ->set('name', 'Test Guest')->set('phone', '0791234567')->call('signIn')
            ->assertSee(__('loyalty.your_balance', ['n' => 15]))
            ->assertSee(__('loyalty.why.points', ['n' => 35]))
            ->set('rewardId', $reward->id)
            ->assertSee(__('loyalty.reward_spends', ['n' => 10]))
            ->assertSee('10.50 د.أ')
            // 10.50 left to pay: 2 points
            ->assertSee(__('loyalty.earn_line', ['n' => 2]))
            ->set('acceptTerms', true)->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::first();
        $this->assertSame($reward->id, $order->reward_id);
        $this->assertEquals(10.5, $order->total);
        $this->assertSame(5, Points::balance($customer));
    }

    public function test_a_free_item_asks_its_required_options_at_checkout(): void
    {
        $customer = Customer::factory()->create(['phone' => '0791234567']);
        session(['customer_id' => $customer->id]);
        Points::adjust($customer, 10, 'Test', $this->owner, (string) Str::uuid());
        $coffee = Product::factory()->create(['price' => 2, 'name_ar' => 'قهوة تجربة']);
        $group = OptionGroup::factory()->required()->create(['product_id' => $coffee->id, 'name_ar' => 'السكر']);
        $sugar = OptionValue::factory()->create(['option_group_id' => $group->id, 'name_ar' => 'وسط', 'price' => 0]);
        $reward = LoyaltyReward::factory()->freeItem($coffee)->create(['points' => 10]);

        Livewire::test(Checkout::class)
            ->set('name', 'Test Guest')->set('phone', '0791234567')->call('signIn')
            ->set('rewardId', $reward->id)
            ->assertSee('السكر')
            ->set('acceptTerms', true)->call('placeOrder')
            ->assertHasErrors("rewardOptions.{$group->id}")
            ->set("rewardOptions.{$group->id}", (string) $sugar->id)
            ->set('acceptTerms', true)->call('placeOrder')
            ->assertHasNoErrors();

        $line = Order::first()->lines()->where('reward', true)->first();
        $this->assertSame('قهوة تجربة', $line->name_ar);
        $this->assertSame('وسط', $line->options[0]['name_ar']);
    }

    public function test_my_points_shows_balance_pending_history_and_the_next_reward(): void
    {
        $this->get('/points')->assertOk()->assertSee(__('loyalty.guest_title'));

        $customer = Customer::factory()->create();
        Points::adjust($customer, 4, 'Welcome', $this->owner, (string) Str::uuid());
        LoyaltyReward::factory()->create(['points' => 10, 'name_ar' => 'خصم دينار']);
        $order = app(PlaceOrder::class)->handle($customer, OrderChannel::Pickup, PaymentMethod::Cash);
        session(['customer_id' => $customer->id]);

        $this->get('/points')->assertOk()
            ->assertSee(__('loyalty.points', ['n' => 4]))
            ->assertSee(__('loyalty.pending'))
            ->assertSee(__('loyalty.next', ['n' => 6, 'name' => 'خصم دينار']))
            ->assertSee('Welcome')
            ->assertSee(route('points.terms'), false);
        $this->get('/orders')->assertSee(route('points'), false);
        $this->get('/points/terms')->assertOk()->assertSee(__('loyalty.terms.title'))->assertSee('كل 5.00 د.أ = 1 نقطة');
    }

    public function test_the_order_page_and_the_receipt_show_the_points_block(): void
    {
        $customer = Customer::factory()->create();
        LoyaltyReward::factory()->create(['points' => 10, 'name_ar' => 'خصم دينار']);
        $order = app(PlaceOrder::class)->handle($customer, OrderChannel::Pickup, PaymentMethod::Cash);
        session(['customer_id' => $customer->id]);

        $this->get(route('orders.show', $order))->assertOk()
            ->assertSee(__('loyalty.invoice_points', ['n' => 2]))
            ->assertSee(__('loyalty.earn_after'))
            ->assertSee(__('loyalty.invoice_balance', ['n' => 0]))
            ->assertSee(__('loyalty.invoice_next', ['n' => 10, 'name' => 'خصم دينار']));

        $this->actingAs(User::factory()->staff()->create())
            ->get(route('ops.print', $order))->assertOk()
            ->assertSee(__('loyalty.invoice_points', ['n' => 2], 'ar'));

        // Off: both stay as they were
        ShopSettings::set('loyalty.enabled', false);
        $this->get(route('orders.show', $order))->assertDontSee(__('loyalty.invoice_points', ['n' => 2]));
        $this->get(route('ops.print', $order))->assertDontSee(__('loyalty.invoice_points', ['n' => 2], 'ar'));
    }

    public function test_the_live_status_mentions_the_points_of_a_completed_order(): void
    {
        $customer = Customer::factory()->create();
        $order = app(PlaceOrder::class)->handle($customer, OrderChannel::Pickup, PaymentMethod::Cash);
        session(['customer_id' => $customer->id]);

        $this->getJson('/live/orders')->assertJsonPath('orders.0.points_added', null);

        foreach ([OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Ready, OrderStatus::Completed] as $status) {
            $order->moveTo($status, $this->owner);
        }

        $this->getJson('/live/orders')->assertJsonPath('orders.0.points_added', __('loyalty.toast_added', ['n' => 2]));
    }
}
