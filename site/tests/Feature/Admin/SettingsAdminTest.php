<?php

namespace Tests\Feature\Admin;

use App\Filament\Pages\Settings\DeliverySettings;
use App\Filament\Pages\Settings\PaymentSettings;
use App\Filament\Pages\Settings\StorefrontSettings;
use App\Livewire\Checkout;
use App\Models\Customer;
use App\Models\Product;
use App\Models\SalesUnit;
use App\Shop\Cart;
use App\Shop\DeliveryPricing;
use App\Shop\ShopSettings;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

class SettingsAdminTest extends AdminTestCase
{
    public function test_the_pages_open_with_todays_platform_values(): void
    {
        $this->asOwner();

        // admin-audit.md: cash only, CliQ off and empty; delivery off with no bands; pickup on; 0.50 JOD a person
        Livewire::test(PaymentSettings::class)->assertSchemaStateSet([
            'payments.cash.enabled' => true,
            'payments.visa_on_delivery.enabled' => false,
            'payments.cliq.enabled' => false,
            'payments.cliq.alias' => null,
        ], 'form');

        Livewire::test(DeliverySettings::class)->assertSchemaStateSet([
            'delivery.enabled' => false,
            'pickup.enabled' => true,
            'delivery.origin.lat' => 32.538234,
            'delivery.origin.lng' => 35.865936,
        ], 'form')->assertSet('data.delivery.bands', []);

        Livewire::test(StorefrontSettings::class)->assertSchemaStateSet([
            'sales_units.call_waiter' => true,
            'sales_units.per_person_fee' => 0.5,
            'contact.phone' => '0798109090',
        ], 'form');
    }

    public function test_payment_methods_follow_the_settings(): void
    {
        $this->asOwner();

        Livewire::test(PaymentSettings::class)
            ->fillForm([
                'payments.cash.enabled' => false,
                'payments.visa_on_delivery.enabled' => true,
                'payments.cliq.enabled' => true,
                'payments.cliq.alias' => 'TESTALIAS',
                'payments.cliq.account_name' => 'Test Holder',
            ])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('TESTALIAS', ShopSettings::get('payments.cliq.alias'));
        $this->assertSame(['visa', 'cliq'], $this->checkout()->instance()->paymentOptions());
        $this->checkout()->set('payment', 'cliq')->assertSee('TESTALIAS')->assertSee('Test Holder');
    }

    public function test_cliq_needs_an_alias_and_a_holder_name(): void
    {
        $this->asOwner();

        Livewire::test(PaymentSettings::class)
            ->fillForm(['payments.cliq.enabled' => true, 'payments.cliq.alias' => '', 'payments.cliq.account_name' => ''])
            ->call('save')
            ->assertHasErrors(['data.payments.cliq.alias', 'data.payments.cliq.account_name']);

        $this->assertNull(ShopSettings::get('payments.cliq.enabled'));
    }

    public function test_at_least_one_payment_method_stays_on(): void
    {
        $this->asOwner();

        Livewire::test(PaymentSettings::class)
            ->fillForm(['payments.cash.enabled' => false, 'payments.visa_on_delivery.enabled' => false, 'payments.cliq.enabled' => false])
            ->call('save')
            ->assertHasErrors('data.payments.cash.enabled');

        $this->assertNull(ShopSettings::get('payments.cash.enabled'));
    }

    public function test_new_delivery_bands_change_the_fee(): void
    {
        $this->asOwner();

        Livewire::test(DeliverySettings::class)
            ->set('data.delivery.enabled', true)
            ->set('data.delivery.bands', [
                ['from' => 3, 'to' => 10, 'fee' => 2.5],
                ['from' => 0, 'to' => 3, 'fee' => 1.25],
            ])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertEquals([['from' => 0, 'to' => 3, 'fee' => 1.25], ['from' => 3, 'to' => 10, 'fee' => 2.5]], ShopSettings::get('delivery.bands'));
        $this->checkout()->assertSee(__('checkout.fast'));

        $pricing = app(DeliveryPricing::class);
        $this->assertSame(1.25, $pricing->feeFor(2));
        $this->assertSame(2.5, $pricing->feeFor(4));
        $this->assertNull($pricing->feeFor(12));
    }

    public function test_bands_with_a_gap_are_saved_with_a_warning_that_names_the_gap(): void
    {
        $this->asOwner();

        Livewire::test(DeliverySettings::class)
            ->set('data.delivery.bands', [
                ['from' => 0, 'to' => 3, 'fee' => 1],
                ['from' => 5, 'to' => 7, 'fee' => 2],
            ])
            ->call('save')
            ->assertHasNoErrors()
            ->assertNotified('تنبيه: العناوين بين 3 و5 كم لن يتوفر لها توصيل.');

        $this->assertEquals([['from' => 0, 'to' => 3, 'fee' => 1], ['from' => 5, 'to' => 7, 'fee' => 2]], ShopSettings::get('delivery.bands'));
        $this->assertNull(app(DeliveryPricing::class)->feeFor(4));
    }

    public function test_a_first_band_that_does_not_start_at_zero_is_saved_with_a_warning(): void
    {
        $this->asOwner();

        Livewire::test(DeliverySettings::class)
            ->set('data.delivery.bands', [['from' => 1.5, 'to' => 4, 'fee' => 1]])
            ->call('save')
            ->assertHasNoErrors()
            ->assertNotified('تنبيه: العناوين بين 0 و1.5 كم لن يتوفر لها توصيل.');

        $this->assertEquals([['from' => 1.5, 'to' => 4, 'fee' => 1]], ShopSettings::get('delivery.bands'));
    }

    public function test_bands_without_a_gap_give_no_warning(): void
    {
        $bands = [['from' => 0, 'to' => 3, 'fee' => 1], ['from' => 3, 'to' => 7, 'fee' => 2]];

        $this->assertSame([], DeliverySettings::warnings(['delivery.bands' => $bands]));
        $this->assertSame([], DeliverySettings::warnings(['delivery.bands' => []]));
        $this->assertCount(1, DeliverySettings::warnings(['delivery.bands' => [$bands[1]]]));
    }

    public function test_the_minimum_order_for_delivery_is_optional_and_between_0_and_100(): void
    {
        $this->asOwner();

        Livewire::test(DeliverySettings::class)->assertSchemaStateSet(['delivery.min_order' => null], 'form');
        $this->assertSame(0.0, app(DeliveryPricing::class)->minimumOrder());

        Livewire::test(DeliverySettings::class)->fillForm(['delivery.min_order' => '3.5'])->call('save')->assertHasNoErrors();
        $this->assertSame(3.5, ShopSettings::get('delivery.min_order'));
        $this->assertSame(3.5, app(DeliveryPricing::class)->minimumOrder());

        Livewire::test(DeliverySettings::class)->fillForm(['delivery.min_order' => '101'])->call('save')->assertHasFormErrors(['delivery.min_order']);
        Livewire::test(DeliverySettings::class)->fillForm(['delivery.min_order' => '-1'])->call('save')->assertHasFormErrors(['delivery.min_order']);
        $this->assertSame(3.5, ShopSettings::get('delivery.min_order'));

        // 0 or an empty box: no minimum
        Livewire::test(DeliverySettings::class)->fillForm(['delivery.min_order' => '0'])->call('save')->assertHasNoErrors();
        $this->assertNull(ShopSettings::get('delivery.min_order'));
        Livewire::test(DeliverySettings::class)->fillForm(['delivery.min_order' => '4'])->call('save');
        Livewire::test(DeliverySettings::class)->fillForm(['delivery.min_order' => null])->call('save')->assertHasNoErrors();
        $this->assertNull(ShopSettings::get('delivery.min_order'));
        $this->assertSame(0.0, app(DeliveryPricing::class)->minimumOrder());
    }

    public function test_bands_cannot_overlap(): void
    {
        $this->asOwner();

        Livewire::test(DeliverySettings::class)
            ->set('data.delivery.bands', [
                ['from' => 0, 'to' => 5, 'fee' => 1],
                ['from' => 4, 'to' => 10, 'fee' => 2],
            ])
            ->call('save')
            ->assertHasErrors('data.delivery.bands');

        $this->assertNull(ShopSettings::get('delivery.bands'));
    }

    public function test_delivery_cannot_be_switched_on_without_bands(): void
    {
        $this->asOwner();

        Livewire::test(DeliverySettings::class)
            ->set('data.delivery.enabled', true)
            ->call('save')
            ->assertHasErrors('data.delivery.enabled');

        $this->assertNull(ShopSettings::get('delivery.enabled'));
        $this->checkout()->assertSet('method', 'pickup')->assertDontSee(__('checkout.fast'));
        $this->checkout()->set('method', 'delivery')->assertSet('method', 'pickup');
    }

    public function test_pickup_switched_off_keeps_table_orders(): void
    {
        $this->asOwner();

        Livewire::test(DeliverySettings::class)->fillForm(['pickup.enabled' => false])->call('save')->assertHasNoErrors();

        $this->assertSame([], $this->checkout()->instance()->methods());

        SalesUnit::factory()->create(['number' => 4]);
        $this->get('/menu?table=TABLE+4&source=qr');
        $this->assertSame('table', $this->checkout()->instance()->channel());
    }

    public function test_the_store_location_is_saved(): void
    {
        $this->asOwner();

        Livewire::test(DeliverySettings::class)
            ->fillForm(['delivery.origin.lat' => '32.5372', 'delivery.origin.lng' => '35.8597'])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertEquals(32.5372, ShopSettings::get('delivery.origin.lat'));
        $this->assertEquals(35.8597, ShopSettings::get('contact.map.lng'));
        $this->get('/contact')->assertSee('query=32.5372,35.8597', false);
    }

    public function test_storefront_settings_change_the_site(): void
    {
        $this->asOwner();
        SalesUnit::factory()->create(['number' => 4]);

        Livewire::test(StorefrontSettings::class)
            ->fillForm([
                'sales_units.call_waiter' => false,
                'sales_units.per_person_fee' => '0.75',
                'contact.phone' => '0790000001',
                'contact.hours.ar' => '10 صباحاً – 1 بعد منتصف الليل',
                'sales_units.order_popup.title.ar' => 'اطلب من طاولتك',
                'sales_units.per_person_note.ar' => 'رسوم الجلسة',
            ])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(0.75, ShopSettings::get('sales_units.per_person_fee'));
        $this->assertSame('', ShopSettings::get('sales_units.order_popup.text.ar'));

        $this->get('/menu?table=TABLE+4&source=qr')
            ->assertDontSee('id="waiterBtn"', false)
            ->assertSee('اطلب من طاولتك')
            ->assertSee(__('shop.people_text', ['fee' => '0.75 د.أ']))
            ->assertSee('tel:0790000001', false)
            ->assertSee('10 صباحاً – 1 بعد منتصف الليل');
        $this->postJson('/waiter-calls')->assertForbidden();
        $this->checkout()->assertSee('رسوم الجلسة');
    }

    public function test_saved_settings_survive_a_new_request(): void
    {
        ShopSettings::set('payments.cliq.alias', 'NEWALIAS');
        config(['shop.payments.cliq.alias' => null]);

        ShopSettings::apply();

        $this->assertSame('NEWALIAS', config('shop.payments.cliq.alias'));
    }

    public function test_only_known_settings_can_be_saved(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        ShopSettings::set('payments.card.enabled', true);
    }

    private function checkout(): Testable
    {
        if (app(Cart::class)->isEmpty()) {
            app(Cart::class)->add(Product::factory()->create(['price' => 4])->id, 1);
            session(['customer_id' => Customer::factory()->create()->id]);
        }

        return Livewire::test(Checkout::class)->call('proceed');
    }
}
