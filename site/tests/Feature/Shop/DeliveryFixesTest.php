<?php

namespace Tests\Feature\Shop;

use App\Enums\OrderChannel;
use App\Enums\PaymentMethod;
use App\Livewire\Checkout;
use App\Models\Customer;
use App\Models\LoyaltyReward;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Shop\Cart;
use App\Shop\DeliveryPricing;
use App\Shop\Loyalty\Points;
use App\Shop\Loyalty\Rewards;
use App\Shop\PlaceOrder;
use App\Shop\ShopSettings;
use Database\Seeders\SalesUnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Delivery fixes found in a full delivery test: the summary of an address outside the bands, the shop's minimum
 * order for delivery, gaps between bands, and the free-delivery reward while delivery is off or the order is not a
 * delivery.
 */
class DeliveryFixesTest extends TestCase
{
    use RefreshDatabase;

    private const ADDRESS = ['building' => 'Test building', 'street' => 'Test street', 'apartment' => '4', 'floor' => '2', 'directions' => '', 'km' => 2];

    private const BUTTON_OFF = 'wire:click="placeOrder" wire:loading.attr="disabled" disabled';

    protected function setUp(): void
    {
        parent::setUp();

        // The cart is 6.00 JOD; the demo distance slider stands in for the pin (a local build without a Google key)
        app(Cart::class)->add(Product::factory()->create(['price' => 3.0, 'prep_time_min' => 5])->id, 2);
        config(['shop.delivery.demo_distance' => true, 'shop.delivery.enabled' => true, 'shop.delivery.bands' => [
            ['from' => 0, 'to' => 3, 'fee' => 1.0],
            ['from' => 3, 'to' => 7, 'fee' => 2.0],
        ]]);
    }

    /* ---------- 1. out of the delivery area ---------- */

    public function test_an_address_outside_the_bands_shows_no_time_and_no_total(): void
    {
        $checkout = $this->delivery(km: 9)
            ->assertSee(__('checkout.out_range'))
            ->assertSee(__('checkout.out_range_help'))
            ->assertSeeHtml('data-due>—</span>')
            ->assertDontSee(__('orders.times.estimate_arrive', ['n' => 5]))
            ->assertSeeHtml(self::BUTTON_OFF);

        $this->assertSame('—', $checkout->get('totals')['eta']);
        $this->assertSame('This address is outside the delivery area. Change the address or choose pickup from the branch.', __('checkout.out_range_help', [], 'en'));

        $checkout->set('acceptTerms', true)->call('placeOrder')->assertHasErrors('savedAddress');
        $this->assertSame(0, Order::count());
    }

    public function test_an_address_in_a_gap_between_bands_is_outside_the_area_too(): void
    {
        config(['shop.delivery.bands' => [['from' => 0, 'to' => 3, 'fee' => 1.0], ['from' => 5, 'to' => 7, 'fee' => 2.0]]]);

        $this->delivery(km: 4)->assertSee(__('checkout.out_range_help'))->assertSeeHtml('data-due>—</span>')->assertSeeHtml(self::BUTTON_OFF);
    }

    public function test_an_address_inside_the_bands_keeps_the_time_and_the_total(): void
    {
        $this->delivery(km: 2)
            ->assertDontSee(__('checkout.out_range_help'))
            ->assertDontSee(__('checkout.out_range'))
            ->assertSeeHtml('data-due>7.00 د.أ</span>')
            ->assertDontSeeHtml(self::BUTTON_OFF);
    }

    public function test_pickup_is_one_tap_away_from_an_address_outside_the_area(): void
    {
        $this->delivery(km: 9)
            ->set('method', 'pickup')
            ->assertDontSee(__('checkout.out_range_help'))
            ->assertSeeHtml('data-due>6.00 د.أ</span>')
            ->set('acceptTerms', true)->call('placeOrder')->assertHasNoErrors();

        $this->assertSame(OrderChannel::Pickup, Order::first()->channel);
    }

    /* ---------- 2. minimum order for delivery ---------- */

    public function test_no_minimum_is_the_default(): void
    {
        $this->assertNull(config('shop.delivery.min_order'));
        $this->assertSame(0.0, app(DeliveryPricing::class)->minimumOrder());
        $this->assertSame(0.0, app(DeliveryPricing::class)->shortOfMinimum(0.5));
    }

    public function test_a_delivery_order_below_the_minimum_is_stopped_with_what_is_missing(): void
    {
        config(['shop.delivery.min_order' => 6.5]);

        $this->delivery(km: 2)
            ->assertSee('الحد الأدنى للتوصيل 6.50 د.أ، أضف 0.50 د.أ')
            ->assertSeeHtml(self::BUTTON_OFF);

        $this->assertSame('Minimum for delivery is 6.50 JOD, add 0.50 JOD', __('checkout.min_order', ['min' => '6.50 JOD', 'more' => '0.50 JOD'], 'en'));
    }

    public function test_a_tampered_request_below_the_minimum_is_refused_by_the_server(): void
    {
        config(['shop.delivery.min_order' => 6.5]);

        // The button is off in the page; the call is sent anyway
        $this->delivery(km: 2)->set('acceptTerms', true)->call('placeOrder')->assertHasErrors('minimum');
        $this->assertSame(0, Order::count());

        // And PlaceOrder itself refuses, whoever calls it
        try {
            app(PlaceOrder::class)->handle(customer: Customer::factory()->create(), channel: OrderChannel::Delivery, payment: PaymentMethod::Cash, address: self::ADDRESS);
            $this->fail('An order below the minimum was saved.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('minimum', $e->errors());
        }
        $this->assertSame(0, Order::count());
    }

    public function test_a_delivery_order_at_the_minimum_is_saved(): void
    {
        config(['shop.delivery.min_order' => 6.0]);

        $this->delivery(km: 2)
            ->assertDontSee('الحد الأدنى للتوصيل')
            ->assertDontSeeHtml(self::BUTTON_OFF)
            ->set('acceptTerms', true)->call('placeOrder')->assertHasNoErrors();

        $this->assertSame(['6.00', '1.00', '7.00'], [Order::first()->subtotal, Order::first()->delivery_fee, Order::first()->total]);
    }

    public function test_a_delivery_order_above_the_minimum_is_saved(): void
    {
        config(['shop.delivery.min_order' => 5.0]);

        $this->delivery(km: 2)->assertDontSee('الحد الأدنى للتوصيل')->set('acceptTerms', true)->call('placeOrder')->assertHasNoErrors();

        $this->assertSame(1, Order::count());
    }

    public function test_the_minimum_counts_the_items_before_the_fee_and_before_a_reward(): void
    {
        // 6.00 of items: the 1.00 fee does not lift a cart of 6.00 over a minimum of 6.5 …
        config(['shop.delivery.min_order' => 6.5]);
        $this->assertSame(0.5, $this->delivery(km: 2)->get('totals')['min_short']);

        // … and a reward of 1 JOD off does not push a cart of 6.00 under a minimum of 6.00
        config(['shop.delivery.min_order' => 6.0]);
        ShopSettings::setMany(['loyalty.enabled' => true, 'loyalty.earn.amount' => 5, 'loyalty.earn.points' => 1]);
        $reward = LoyaltyReward::factory()->create(['points' => 10]);

        $checkout = $this->delivery(km: 2);
        Points::adjust(Customer::first(), 10, 'Test', User::factory()->owner()->create(), (string) Str::uuid());
        $checkout->set('rewardId', (string) $reward->id)->set('acceptTerms', true)->call('placeOrder')->assertHasNoErrors();

        $this->assertSame(['6.00', '6.00'], [Order::first()->subtotal, Order::first()->total]);
    }

    public function test_pickup_never_has_a_minimum(): void
    {
        config(['shop.delivery.min_order' => 20.0]);

        $this->signedIn()
            ->set('method', 'pickup')
            ->assertDontSee('الحد الأدنى للتوصيل')
            ->assertDontSeeHtml(self::BUTTON_OFF)
            ->set('acceptTerms', true)->call('placeOrder')->assertHasNoErrors();

        $this->assertSame(OrderChannel::Pickup, Order::first()->channel);
    }

    public function test_a_table_order_never_has_a_minimum(): void
    {
        config(['shop.delivery.min_order' => 20.0]);
        $this->seed(SalesUnitSeeder::class);
        $this->get('/?table=TABLE%207&source=qr');
        // A table guest who had picked delivery before scanning the code
        session(['checkout.method' => 'delivery']);

        $this->signedIn()
            ->assertDontSee('الحد الأدنى للتوصيل')
            ->set('acceptTerms', true)->call('placeOrder')->assertHasNoErrors();

        $this->assertSame(OrderChannel::Table, Order::first()->channel);
    }

    /* ---------- 3. gaps between bands ---------- */

    public function test_gaps_between_bands_and_a_late_first_band_are_found(): void
    {
        $this->assertSame([], DeliveryPricing::gaps([]));
        $this->assertSame([], DeliveryPricing::gaps([['from' => 0, 'to' => 3], ['from' => 3, 'to' => 7]]));
        $this->assertSame([['from' => 3.0, 'to' => 5.0]], DeliveryPricing::gaps([['from' => 0, 'to' => 3], ['from' => 5, 'to' => 7]]));
        $this->assertSame([['from' => 0.0, 'to' => 1.5]], DeliveryPricing::gaps([['from' => 1.5, 'to' => 4]]));
        // Out of order, two gaps
        $this->assertSame([['from' => 0.0, 'to' => 1.0], ['from' => 2.0, 'to' => 4.0]], DeliveryPricing::gaps([['from' => 4, 'to' => 6], ['from' => 1, 'to' => 2]]));

        $this->assertSame(['تنبيه: العناوين بين 3 و5 كم لن يتوفر لها توصيل.'], DeliveryPricing::gapWarnings([['from' => 0, 'to' => 3], ['from' => 5, 'to' => 7]]));
        $this->assertSame(['تنبيه: العناوين بين 0 و1.5 كم لن يتوفر لها توصيل.'], DeliveryPricing::gapWarnings([['from' => 1.5, 'to' => 4]]));
        app()->setLocale('en');
        $this->assertSame(['Warning: addresses between 3 and 5 km will get no delivery.'], DeliveryPricing::gapWarnings([['from' => 0, 'to' => 3], ['from' => 5, 'to' => 7]]));
    }

    /* ---------- 4. the free-delivery reward ---------- */

    public function test_free_delivery_is_never_offered_or_applied_while_delivery_is_off(): void
    {
        config(['shop.delivery.enabled' => false]);
        [$customer, $reward] = $this->customerWithFreeDelivery();

        // The checkout
        $checkout = $this->signedIn()->assertDontSee('توصيل مجاني');
        $this->assertCount(0, $checkout->get('loyalty')['options']);

        // "نقاطي": the list and the bar to the next reward
        session(['customer_id' => $customer->id]);
        $this->get('/points')->assertOk()->assertDontSee('توصيل مجاني');
        $this->assertNull(Points::nextReward(0));

        // The server, whatever the request says: as a delivery order and as a pickup order
        foreach (['delivery', 'pickup', 'table', 'street'] as $channel) {
            $this->assertRewardRefused($customer, $reward, $channel, 1.0);
        }
        $checkout->set('rewardId', (string) $reward->id)->set('acceptTerms', true)->call('placeOrder');
        $this->assertSame(20, Points::balance($customer), 'No points were spent on free delivery.');
        $this->assertSame(0, (int) Order::sum('reward_points'));
    }

    public function test_free_delivery_is_never_offered_or_applied_on_an_order_that_is_not_a_delivery(): void
    {
        [$customer, $reward] = $this->customerWithFreeDelivery();

        // Pickup, with delivery on
        $checkout = $this->signedIn()->set('method', 'pickup')->assertDontSee('توصيل مجاني');
        $this->assertCount(0, $checkout->get('loyalty')['options']);

        foreach (['pickup', 'table', 'street'] as $channel) {
            $this->assertRewardRefused($customer, $reward, $channel, 0.0);
            // Even with a fee in the request
            $this->assertRewardRefused($customer, $reward, $channel, 1.0);
        }

        $checkout->set('rewardId', (string) $reward->id)->set('acceptTerms', true)->call('placeOrder');
        $this->assertSame(20, Points::balance($customer), 'No points were spent on free delivery.');
        $this->assertSame(0, (int) Order::sum('reward_points'));
    }

    public function test_the_points_exchange_never_pays_a_delivery_fee(): void
    {
        ShopSettings::setMany(['loyalty.redeem.enabled' => true, 'loyalty.redeem.mode' => 'value', 'loyalty.redeem.value.points' => 1, 'loyalty.redeem.value.jod' => 1, 'loyalty.redeem.min_points' => 1, 'loyalty.redeem.max_share' => 100]);
        [$customer] = $this->customerWithFreeDelivery();

        // 20 points are worth 20 JOD here; the items are 6.00 and the fee 2.00: the fee stays to pay
        $quote = Rewards::quote($customer, app(Cart::class)->lines(), 'delivery', 2.0, 0.0, null, [], ['points' => 20]);

        $this->assertSame(0, $quote->feeDiscountFils);
        $this->assertLessThanOrEqual(6000, $quote->redeemDiscountFils);
        $this->assertGreaterThanOrEqual(2000, $quote->totalFils());
    }

    public function test_free_delivery_is_offered_and_takes_the_fee_off_on_a_delivery_order(): void
    {
        [$customer, $reward] = $this->customerWithFreeDelivery();

        $checkout = $this->delivery(km: 2)->assertSee('توصيل مجاني');
        $this->assertTrue($checkout->get('loyalty')['options']->first()['usable']);

        $checkout->set('rewardId', (string) $reward->id)->set('acceptTerms', true)->call('placeOrder')->assertHasNoErrors();

        $this->assertSame(['6.00', '6.00'], [Order::first()->subtotal, Order::first()->total]);
        $this->assertSame(10, Points::balance($customer));
    }

    /* ---------- helpers ---------- */

    private function assertRewardRefused(Customer $customer, LoyaltyReward $reward, string $channel, float $fee): void
    {
        try {
            Rewards::quote($customer, app(Cart::class)->lines(), $channel, $fee, 0.0, $reward);
            $this->fail("Free delivery was applied on a {$channel} order.");
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('reward', $e->errors());
        }
    }

    /**
     * @return array{Customer, LoyaltyReward}
     */
    private function customerWithFreeDelivery(): array
    {
        ShopSettings::setMany(['loyalty.enabled' => true, 'loyalty.earn.amount' => 5, 'loyalty.earn.points' => 1]);
        $reward = LoyaltyReward::factory()->freeDelivery()->create(['points' => 10]);
        // The customer the checkout signs in (same phone)
        $this->signedIn();
        $customer = Customer::firstOrFail();
        Points::adjust($customer, 20, 'Test', User::factory()->owner()->create(), (string) Str::uuid());

        return [$customer, $reward];
    }

    private function delivery(float $km): Testable
    {
        return $this->signedIn()
            ->set('method', 'delivery')
            ->set('address', [...self::ADDRESS, 'km' => $km])
            ->call('saveAddress')
            ->assertHasNoErrors();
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
