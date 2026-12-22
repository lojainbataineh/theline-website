<?php

namespace Tests\Feature\Shop;

use App\Livewire\Checkout;
use App\Models\Product;
use App\Models\SalesUnit;
use App\Shop\Cart;
use Database\Seeders\SalesUnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Step 5 checkout: "check, then review". Confirm and pay checks every rule an order needs and shows the review;
 * nothing is saved or sent (orders arrive in the next step).
 */
class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private const ADDRESS = ['building' => 'Test building', 'street' => 'Test street', 'apartment' => '4', 'floor' => '2', 'directions' => '', 'km' => 4];

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->product = Product::factory()->create(['price' => 3.0, 'prep_time_min' => 5, 'name_ar' => 'لاتيه تجربة']);
        app(Cart::class)->add($this->product->id, 2);
    }

    public function test_the_checkout_page_shows_the_cart(): void
    {
        $this->get('/checkout')->assertOk()->assertSeeLivewire(Checkout::class)->assertSee('6.00 د.أ')->assertSee('لاتيه تجربة');
    }

    public function test_an_empty_cart_shows_the_empty_state(): void
    {
        app(Cart::class)->clear();

        $this->get('/checkout')->assertOk()->assertSee(__('checkout.cart_empty'));
    }

    public function test_every_order_needs_a_signed_in_customer(): void
    {
        Livewire::test(Checkout::class)
            ->call('proceed')
            ->assertSet('signInOpen', true)
            ->assertSet('step', 1)
            ->set('name', 'Test Guest')
            ->set('phone', '079123')
            ->call('signIn')
            ->assertHasErrors('phone')
            ->set('phone', '0791234567')
            ->call('signIn')
            ->assertHasNoErrors()
            ->assertSet('step', 2);

        $this->assertSame(['name' => 'Test Guest', 'phone' => '0791234567'], session('checkout.customer'));
    }

    public function test_a_pickup_order_is_checked_and_reviewed_without_being_saved(): void
    {
        $this->signedIn()
            ->assertSee(__('checkout.pickup'))
            ->assertDontSee(__('checkout.fast'))
            ->set('notes', 'Less sugar')
            ->call('placeOrder')
            ->assertHasNoErrors()
            ->assertSet('review.channel', 'pickup')
            ->assertSet('review.due', 6.0)
            ->assertSet('review.notes', 'Less sugar')
            ->assertSee(__('checkout.review_title'))
            ->assertSee(__('checkout.review_l'));

        $this->assertSame(2, app(Cart::class)->count(), 'The cart is kept: nothing was ordered.');
    }

    public function test_delivery_is_refused_while_the_shop_has_it_off(): void
    {
        $this->signedIn()
            ->set('method', 'delivery')
            ->assertSet('method', 'pickup');

        session(['checkout.method' => 'delivery']);
        Livewire::test(Checkout::class)->assertSet('method', 'pickup');
    }

    public function test_a_delivery_order_needs_an_address_inside_the_bands_once_delivery_is_on(): void
    {
        config(['shop.delivery.enabled' => true, 'shop.delivery.bands' => [
            ['from' => 0, 'to' => 2, 'fee' => 1.0],
            ['from' => 2, 'to' => 5, 'fee' => 1.5],
        ]]);

        $this->signedIn()
            ->set('method', 'delivery')
            ->call('placeOrder')
            ->assertHasErrors('savedAddress')
            ->set('address', [...self::ADDRESS, 'km' => 7])
            ->call('saveAddress')
            ->call('placeOrder')
            ->assertHasErrors('savedAddress')
            ->set('address', self::ADDRESS)
            ->call('saveAddress')
            ->call('placeOrder')
            ->assertHasNoErrors()
            ->assertSet('review.fee', 1.5)
            ->assertSet('review.due', 7.5);
    }

    public function test_the_address_fields_are_required(): void
    {
        config(['shop.delivery.enabled' => true]);

        $this->signedIn()
            ->set('method', 'delivery')
            ->set('address', ['building' => '', 'street' => '', 'apartment' => '', 'floor' => '', 'directions' => '', 'km' => 3])
            ->call('saveAddress')
            ->assertHasErrors(['address.building', 'address.street', 'address.apartment', 'address.floor']);
    }

    public function test_a_qr_table_order_adds_the_per_person_fee(): void
    {
        $this->seedTables();
        $this->get('/?table=TABLE%207&source=qr');
        $this->postJson('/table/people', ['people' => 3])->assertOk()->assertJson(['people' => 3, 'person_fee' => 1.5]);

        $this->signedIn()
            ->assertSee('طاولة 7 (#7)')
            ->assertSee('1.50 د.أ')
            ->call('placeOrder')
            ->assertHasNoErrors()
            ->assertSet('review.channel', 'table')
            ->assertSet('review.people', 3)
            ->assertSet('review.person_fee', 1.5)
            ->assertSet('review.due', 7.5);
    }

    public function test_the_people_count_stays_between_1_and_99(): void
    {
        $this->seedTables();
        $this->get('/?table=7&source=qr');

        $this->postJson('/table/people', ['people' => 0])->assertUnprocessable();
        $this->postJson('/table/people', ['people' => 100])->assertUnprocessable();
        $this->postJson('/table/people', ['people' => 99])->assertOk()->assertJson(['person_fee' => 49.5]);
    }

    public function test_a_table_link_without_the_qr_source_has_no_per_person_fee(): void
    {
        $this->seedTables();
        $this->get('/?table=7');

        $this->postJson('/table/people', ['people' => 3])->assertStatus(409);
        $this->signedIn()->call('placeOrder')->assertSet('review.channel', 'table')->assertSet('review.person_fee', 0.0)->assertSet('review.due', 6.0);
    }

    public function test_a_street_unit_order_needs_the_car_details(): void
    {
        SalesUnit::factory()->street()->create(['number' => 1, 'code' => 'STREET 1', 'name' => 'شارع 1 (#1)']);
        $this->get('/?table=STREET%201&source=qr');

        $this->signedIn()
            ->call('placeOrder')
            ->assertHasErrors(['carType', 'carColor'])
            ->set('carType', 'Kia')
            ->set('carColor', 'White')
            ->call('placeOrder')
            ->assertHasNoErrors()
            ->assertSet('review.channel', 'street');
    }

    public function test_an_unknown_table_code_is_ignored(): void
    {
        $this->seedTables();
        $this->get('/?table=TABLE%2099&source=qr');

        $this->signedIn()->call('placeOrder')->assertSet('review.channel', 'pickup');
    }

    public function test_every_coupon_is_refused(): void
    {
        $this->signedIn()->set('coupon', 'WELCOME')->call('applyCoupon')->assertHasErrors('coupon');
    }

    public function test_online_card_payment_is_refused(): void
    {
        $this->signedIn()->set('payment', 'card')->call('placeOrder')->assertHasErrors('payment')->assertSet('review', null);
    }

    public function test_an_order_note_longer_than_500_characters_is_refused(): void
    {
        $this->signedIn()->set('notes', str_repeat('a', 501))->call('placeOrder')->assertHasErrors('notes');
    }

    public function test_cart_lines_change_from_the_checkout(): void
    {
        $key = app(Cart::class)->lines()->first()->key;

        Livewire::test(Checkout::class)
            ->call('increment', $key)
            ->assertSee('9.00 د.أ')
            ->call('decrement', $key)
            ->assertSee('6.00 د.أ')
            ->call('removeLine', $key)
            ->assertSee(__('checkout.cart_empty'));
    }

    private function signedIn(): Testable
    {
        return Livewire::test(Checkout::class)
            ->set('name', 'Test Guest')
            ->set('phone', '0791234567')
            ->call('signIn')
            ->assertSet('step', 2);
    }

    private function seedTables(): void
    {
        $this->seed(SalesUnitSeeder::class);
    }
}
