<?php

namespace Tests\Feature\Shop;

use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ShopState;
use App\Livewire\Checkout;
use App\Models\Customer;
use App\Models\OptionGroup;
use App\Models\OptionValue;
use App\Models\Order;
use App\Models\Product;
use App\Models\SalesUnit;
use App\Shop\Cart;
use App\Shop\Maps\DrivingDistance;
use App\Shop\ShopStatus;
use Database\Seeders\SalesUnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Checkout saves orders for every channel the shop has, the platform's way: pickup, delivery (when switched on),
 * table (pickup + table + sales unit, with the per-person fee) and street unit (car type and colour).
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

        $this->assertDatabaseHas(Customer::class, ['name' => 'Test Guest', 'phone' => '0791234567']);
        $this->assertSame(Customer::where('phone', '0791234567')->value('id'), session('customer_id'));
    }

    public function test_a_pickup_order_is_saved_as_pending_and_opens_its_tracking_page(): void
    {
        $this->signedIn()
            ->assertSee(__('checkout.pickup'))
            ->assertDontSee(__('checkout.fast'))
            ->set('notes', 'Less sugar')
            ->set('acceptTerms', true)->call('placeOrder')
            ->assertHasNoErrors()
            ->assertRedirect(route('orders.show', Order::first()));

        $order = Order::with(['lines', 'statusChanges'])->first();
        $this->assertSame(OrderChannel::Pickup, $order->channel);
        $this->assertSame('pickup', $order->delivery_method);
        $this->assertNull($order->sales_unit_id);
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame(1001, $order->number);
        $this->assertSame('6.00', $order->subtotal);
        $this->assertSame('6.00', $order->total);
        $this->assertSame('Less sugar', $order->notes);
        $this->assertSame(5, $order->prep_minutes);
        $this->assertSame(PaymentMethod::Cash, $order->payment_method);
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);
        $this->assertSame(['Test Guest', '0791234567'], [$order->customer_name, $order->customer_phone]);
        $this->assertSame([null, 'pending'], [$order->statusChanges->first()->from_status, $order->statusChanges->first()->to_status->value]);
        $this->assertTrue(app(Cart::class)->isEmpty(), 'The cart is cleared once the order is saved.');

        $this->get(route('orders.show', $order))->assertOk()->assertSee(__('orders.placed_title'))->assertSee('#1001');
        $this->get(route('orders.show', $order))->assertOk()->assertDontSee(__('orders.placed_title'));
    }

    public function test_each_line_is_saved_as_a_snapshot_with_its_options_and_note(): void
    {
        app(Cart::class)->clear();
        $product = Product::factory()->create(['price' => 3.0, 'name_ar' => 'لاتيه', 'name_en' => 'Latte']);
        $extras = OptionGroup::factory()->for($product)->multiple()->create(['name_ar' => 'إضافات', 'name_en' => 'Extras']);
        $caramel = OptionValue::factory()->for($extras, 'group')->create(['name_ar' => 'كراميل', 'name_en' => 'Caramel', 'price' => 0.5]);
        app(Cart::class)->add($product->id, 2, [$caramel->id], 'Oat milk');

        $this->signedIn()->set('acceptTerms', true)->call('placeOrder')->assertHasNoErrors();

        $line = Order::first()->lines->first();
        $this->assertSame(['لاتيه', 'Latte', '3.50', 2, '7.00', 'Oat milk'], [$line->name_ar, $line->name_en, $line->unit_price, $line->qty, $line->total, $line->note]);
        // The value's id is kept too, so "order again" finds the same option later (FEATURE-REVIEW item 10)
        $this->assertEquals([['id' => $caramel->id, 'group_ar' => 'إضافات', 'group_en' => 'Extras', 'name_ar' => 'كراميل', 'name_en' => 'Caramel', 'price' => 0.5]], $line->options);

        $product->update(['price' => 9.0, 'name_ar' => 'اسم جديد']);
        $this->assertSame(['لاتيه', '3.50'], [$line->fresh()->name_ar, $line->fresh()->unit_price], 'A later menu change does not rewrite an old order.');
    }

    public function test_order_numbers_follow_on(): void
    {
        Order::factory()->create(['number' => 1041]);

        $this->signedIn()->set('acceptTerms', true)->call('placeOrder')->assertHasNoErrors();

        $this->assertSame(1042, Order::latest('id')->first()->number);
    }

    public function test_no_order_is_saved_while_the_shop_is_not_receiving_orders(): void
    {
        ShopStatus::change(ShopState::Paused, null, 'admin');

        $this->get('/checkout')->assertSee(__('orders.closed'));
        $this->get('/menu')->assertSee(__('orders.closed_bar'));
        $this->signedIn()->set('acceptTerms', true)->call('placeOrder')->assertHasErrors('closed');

        $this->assertSame(0, Order::count());
        $this->assertSame(2, app(Cart::class)->count());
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
        // The demo distance slider: a local build without a Google server key
        config(['shop.delivery.demo_distance' => true, 'shop.delivery.enabled' => true, 'shop.delivery.bands' => [
            ['from' => 0, 'to' => 2, 'fee' => 1.0],
            ['from' => 2, 'to' => 5, 'fee' => 1.5],
        ]]);

        $this->signedIn()
            ->set('method', 'delivery')
            ->set('acceptTerms', true)->call('placeOrder')
            ->assertHasErrors('savedAddress')
            ->set('address', [...self::ADDRESS, 'km' => 7])
            ->call('saveAddress')
            ->set('acceptTerms', true)->call('placeOrder')
            ->assertHasErrors('savedAddress')
            ->set('address', self::ADDRESS)
            ->call('saveAddress')
            ->set('acceptTerms', true)->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::first();
        $this->assertSame(OrderChannel::Delivery, $order->channel);
        $this->assertSame('delivery', $order->delivery_method);
        $this->assertEquals(['building' => 'Test building', 'street' => 'Test street', 'apartment' => '4', 'floor' => '2', 'directions' => ''], $order->address);
        $this->assertSame(['4.00', '1.50', '7.50'], [$order->distance_km, $order->delivery_fee, $order->total]);
    }

    public function test_the_address_fields_are_required(): void
    {
        config(['shop.delivery.enabled' => true, 'shop.delivery.demo_distance' => true]);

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
            ->set('acceptTerms', true)->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::first();
        $this->assertSame(OrderChannel::Table, $order->channel);
        $this->assertSame('pickup', $order->delivery_method, 'A table order is pickup at the branch plus the table, as on the platform.');
        $this->assertSame(SalesUnit::where('number', 7)->value('id'), $order->sales_unit_id);
        $this->assertSame('طاولة 7 (#7)', $order->sales_unit_name);
        $this->assertSame('TABLE 7', $order->table_code);
        $this->assertSame([3, '1.50', '6.00', '7.50'], [$order->people, $order->person_fee, $order->subtotal, $order->total]);
    }

    public function test_a_table_order_keeps_the_code_as_it_was_scanned(): void
    {
        $this->seedTables();
        $this->get('/?table=table-19&source=qr');

        $this->signedIn()->set('acceptTerms', true)->call('placeOrder')->assertHasNoErrors();

        $this->assertSame(['table-19', 'طاولة 19 (#19)', 1], [Order::first()->table_code, Order::first()->sales_unit_name, Order::first()->people]);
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
        $this->signedIn()->set('acceptTerms', true)->call('placeOrder')->assertHasNoErrors();

        $order = Order::first();
        $this->assertSame([OrderChannel::Table, 0, '0.00', '6.00'], [$order->channel, $order->people, $order->person_fee, $order->total]);
    }

    public function test_a_street_unit_order_needs_the_car_details(): void
    {
        SalesUnit::factory()->street()->create(['number' => 1, 'code' => 'STREET 1', 'name' => 'شارع 1 (#1)']);
        $this->get('/?table=STREET%201&source=qr');

        $this->signedIn()
            ->set('acceptTerms', true)->call('placeOrder')
            ->assertHasErrors(['carType', 'carColor'])
            ->set('carType', 'Kia')
            ->set('carColor', 'White')
            ->set('acceptTerms', true)->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::first();
        $this->assertSame([OrderChannel::Street, 'pickup', 'Kia', 'White', 'شارع 1 (#1)', 0], [$order->channel, $order->delivery_method, $order->car_type, $order->car_color, $order->sales_unit_name, $order->people]);
    }

    public function test_an_unknown_table_code_is_ignored(): void
    {
        $this->seedTables();
        $this->get('/?table=TABLE%2099&source=qr');

        $this->signedIn()->set('acceptTerms', true)->call('placeOrder')->assertHasNoErrors();

        $this->assertSame([OrderChannel::Pickup, null], [Order::first()->channel, Order::first()->sales_unit_id]);
    }

    public function test_every_coupon_is_refused(): void
    {
        $this->signedIn()->set('coupon', 'WELCOME')->call('applyCoupon')->assertHasErrors('coupon');
    }

    public function test_online_card_payment_is_refused(): void
    {
        $this->signedIn()->set('payment', 'card')->set('acceptTerms', true)->call('placeOrder')->assertHasErrors('payment');
        $this->signedIn()->set('payment', 'cliq')->set('acceptTerms', true)->call('placeOrder')->assertHasErrors('payment');

        $this->assertSame(0, Order::count(), 'CliQ and Visa are OFF for this shop, like online card.');
    }

    public function test_visa_on_delivery_is_saved_once_switched_on(): void
    {
        config(['shop.payments.visa_on_delivery.enabled' => true]);

        $this->signedIn()->set('payment', 'visa')->set('acceptTerms', true)->call('placeOrder')->assertHasNoErrors();

        $this->assertSame([PaymentMethod::Visa, PaymentStatus::Unpaid], [Order::first()->payment_method, Order::first()->payment_status]);
    }

    public function test_a_cliq_order_keeps_its_receipt_on_the_private_disk_once_switched_on(): void
    {
        Storage::fake('local');
        config(['shop.payments.cliq' => ['enabled' => true, 'alias' => 'THELINE', 'account_name' => 'The Line']]);

        $checkout = $this->signedIn()->set('payment', 'cliq')->assertSee('THELINE');
        $checkout->set('acceptTerms', true)->call('placeOrder')->assertHasErrors('receipt');

        $checkout->set('receipt', UploadedFile::fake()->image('transfer.jpg'))->set('acceptTerms', true)->call('placeOrder')->assertHasNoErrors();

        $order = Order::first();
        $this->assertSame([PaymentMethod::Cliq, PaymentStatus::AwaitingReview], [$order->payment_method, $order->payment_status]);
        Storage::disk('local')->assertExists($order->receipt_path);
        $this->assertStringStartsWith('receipts/', $order->receipt_path);
    }

    public function test_an_order_note_longer_than_500_characters_is_refused(): void
    {
        $this->signedIn()->set('notes', str_repeat('a', 501))->set('acceptTerms', true)->call('placeOrder')->assertHasErrors('notes');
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

    public function test_a_returning_customer_keeps_one_account(): void
    {
        $this->signedIn()->set('acceptTerms', true)->call('placeOrder');
        app(Cart::class)->add($this->product->id);
        $this->signedIn()->set('acceptTerms', true)->call('placeOrder');

        $this->assertSame(1, Customer::count());
        $this->assertSame(2, Customer::first()->orders()->count());
    }

    /* ---------- the delivery pin and the driving distance (protocol Step 8) ---------- */

    private const PIN = ['lat' => 32.5500, 'lng' => 35.8500];

    private function deliveryOn(): void
    {
        config([
            'shop.delivery.enabled' => true,
            'shop.delivery.demo_distance' => false,
            'services.google_maps.server_key' => 'server-test-key',
            'shop.delivery.bands' => [['from' => 0, 'to' => 2, 'fee' => 1.0], ['from' => 2, 'to' => 5, 'fee' => 1.5], ['from' => 5, 'to' => 10, 'fee' => 3.0]],
        ]);
    }

    private function routesAnswer(int $meters): void
    {
        Http::fake([DrivingDistance::ENDPOINT => Http::response(['routes' => [['distanceMeters' => $meters]]])]);
    }

    private function pinnedAddress(): array
    {
        return [...self::ADDRESS, 'km' => 0, 'lat' => null, 'lng' => null, 'estimated' => false];
    }

    public function test_the_server_measures_the_driving_distance_from_the_pin_and_charges_its_band(): void
    {
        $this->deliveryOn();
        $this->routesAnswer(4200);

        $this->signedIn()
            ->set('method', 'delivery')
            ->set('address', $this->pinnedAddress())
            ->dispatch('pin-picked', lat: self::PIN['lat'], lng: self::PIN['lng'])
            ->assertSet('address.km', 4.2)
            ->assertSet('address.estimated', false)
            ->call('saveAddress')
            ->set('acceptTerms', true)->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::first();
        $this->assertSame(['4.20', '1.50'], [$order->distance_km, $order->delivery_fee]);
        $this->assertSame(self::PIN['lat'], $order->address['lat']);
        $this->assertFalse($order->distanceEstimated());
        $this->assertArrayNotHasKey('origin', $order->address);
        $this->assertStringContainsString('query=32.55,35.85', $order->mapUrl());

        Http::assertSent(fn ($request): bool => $request->url() === DrivingDistance::ENDPOINT
            && $request->hasHeader('X-Goog-Api-Key', 'server-test-key')
            && $request->hasHeader('X-Goog-FieldMask', 'routes.distanceMeters,routes.duration')
            && $request['travelMode'] === 'DRIVE'
            && $request['destination']['location']['latLng']['latitude'] === self::PIN['lat']);
    }

    public function test_a_distance_typed_in_the_page_is_ignored(): void
    {
        $this->deliveryOn();
        $this->routesAnswer(8000);

        $this->signedIn()
            ->set('method', 'delivery')
            ->set('address', $this->pinnedAddress())
            ->dispatch('pin-picked', lat: self::PIN['lat'], lng: self::PIN['lng'])
            ->set('address.km', 0.5)
            ->call('saveAddress')
            ->set('acceptTerms', true)->call('placeOrder')
            ->assertHasNoErrors();

        $this->assertSame(['8.00', '3.00'], [Order::first()->distance_km, Order::first()->delivery_fee]);
    }

    public function test_a_pin_is_needed_without_the_demo_slider(): void
    {
        $this->deliveryOn();

        $this->signedIn()
            ->set('method', 'delivery')
            ->set('address', [...$this->pinnedAddress(), 'km' => 3])
            ->call('saveAddress')
            ->assertHasErrors(['address.lat']);
    }

    public function test_the_address_sheet_map_has_a_height_so_the_customer_sees_it(): void
    {
        // Google draws into the canvas but gives it no height: without this rule the pin is invisible in the sheet.
        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertMatchesRegularExpression('/(^|\})\s*\.pin-map-canvas\s*\{[^}]*\bheight\s*:/m', $css);
    }

    public function test_out_of_area_is_refused(): void
    {
        $this->deliveryOn();
        $this->routesAnswer(14000);

        $this->signedIn()
            ->set('method', 'delivery')
            ->set('address', $this->pinnedAddress())
            ->dispatch('pin-picked', lat: self::PIN['lat'], lng: self::PIN['lng'])
            ->call('saveAddress')
            ->set('acceptTerms', true)->call('placeOrder')
            ->assertHasErrors('savedAddress');

        $this->assertSame(0, Order::count());
    }

    public function test_without_a_server_key_the_distance_is_a_marked_estimate(): void
    {
        $this->deliveryOn();
        config(['services.google_maps.server_key' => '']);
        Http::fake();

        $this->signedIn()
            ->set('method', 'delivery')
            ->set('address', $this->pinnedAddress())
            ->dispatch('pin-picked', lat: self::PIN['lat'], lng: self::PIN['lng'])
            ->assertSet('address.estimated', true)
            ->call('saveAddress')
            ->set('acceptTerms', true)->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::first();
        $this->assertTrue($order->distanceEstimated());
        $straight = DrivingDistance::straightKm(32.538234, 35.865936, self::PIN['lat'], self::PIN['lng']);
        $this->assertEqualsWithDelta(round($straight * 1.3, 2), (float) $order->distance_km, 0.01);
        Http::assertNothingSent();
    }

    public function test_the_distance_is_measured_again_only_when_the_shop_moved_its_pin(): void
    {
        $this->deliveryOn();
        // One answer per measurement: Http::fake keeps the first stub for a URL, so later stubs would never answer
        Http::fake([DrivingDistance::ENDPOINT => Http::sequence()
            ->push(['routes' => [['distanceMeters' => 3000]]])
            ->push(['routes' => [['distanceMeters' => 9000]]])]);

        $checkout = $this->signedIn()
            ->set('method', 'delivery')
            ->set('address', $this->pinnedAddress())
            ->dispatch('pin-picked', lat: self::PIN['lat'], lng: self::PIN['lng'])
            ->call('saveAddress');

        config(['shop.delivery.origin.lat' => 32.5600, 'shop.delivery.origin.lng' => 35.8600]);

        $checkout->set('acceptTerms', true)->call('placeOrder')->assertHasNoErrors();

        $this->assertSame(['9.00', '3.00'], [Order::first()->distance_km, Order::first()->delivery_fee]);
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
