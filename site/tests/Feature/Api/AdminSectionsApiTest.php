<?php

namespace Tests\Feature\Api;

use App\Enums\OrderStatus;
use App\Models\ContactMessage;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\SalesUnit;
use App\Models\User;
use App\Shop\ShopSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The web admin's sections in the dashboard app's drawer (docs/API.md): staff get orders and the live screen only,
 * every other section answers 403 to them on the server; the owner gets all of them with the web admin's rules.
 */
class AdminSectionsApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Accept-Language', 'ar');
    }

    private function asOwner(): void
    {
        Sanctum::actingAs(User::factory()->owner()->create(), ['ops']);
    }

    private function asStaff(): void
    {
        Sanctum::actingAs(User::factory()->staff()->create(), ['ops']);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function ownerEndpoints(): array
    {
        return [
            'menu categories' => ['GET', '/api/v1/products/categories'],
            'products' => ['GET', '/api/v1/products'],
            'add product' => ['POST', '/api/v1/products'],
            'edit product' => ['PATCH', '/api/v1/products/1'],
            'product options' => ['PUT', '/api/v1/products/1/options'],
            'categories' => ['GET', '/api/v1/categories'],
            'reports' => ['GET', '/api/v1/reports/summary'],
            'tables' => ['GET', '/api/v1/sales-units'],
            'add table' => ['POST', '/api/v1/sales-units'],
            'edit table' => ['PATCH', '/api/v1/sales-units/1'],
            'delete table' => ['DELETE', '/api/v1/sales-units/1'],
            'table qr' => ['GET', '/api/v1/sales-units/1/qr'],
            'customers' => ['GET', '/api/v1/customers'],
            'customer' => ['GET', '/api/v1/customers/1'],
            'messages' => ['GET', '/api/v1/contact-messages'],
            'read message' => ['POST', '/api/v1/contact-messages/1/read'],
            'delete message' => ['DELETE', '/api/v1/contact-messages/1'],
            'payment settings' => ['GET', '/api/v1/settings/payments'],
            'save payment settings' => ['PUT', '/api/v1/settings/payments'],
            'store settings' => ['GET', '/api/v1/settings/storefront'],
            'save store settings' => ['PUT', '/api/v1/settings/storefront'],
            'delivery settings' => ['GET', '/api/v1/settings/delivery'],
            'save delivery settings' => ['PUT', '/api/v1/settings/delivery'],
        ];
    }

    #[DataProvider('ownerEndpoints')]
    public function test_staff_are_refused_on_every_owner_section(string $method, string $uri): void
    {
        Product::factory()->create(['id' => 1]);
        SalesUnit::factory()->create(['id' => 1]);
        ContactMessage::factory()->create(['id' => 1]);
        Customer::factory()->create(['id' => 1]);
        $this->asStaff();

        $this->json($method, $uri)->assertForbidden()->assertJsonPath('message', __('ops.owner_only', [], 'ar'));

        $this->assertTrue(SalesUnit::whereKey(1)->exists());
        $this->assertNull(ContactMessage::find(1)->read_at);
    }

    public function test_staff_keep_the_orders_and_the_live_screen(): void
    {
        $this->asStaff();

        $this->getJson('/api/v1/live')->assertOk();
        $this->getJson('/api/v1/orders/today')->assertOk();
        $this->getJson('/api/v1/orders')->assertOk();
        $this->getJson('/api/v1/settings/status')->assertOk();
        $this->getJson('/api/v1/waiter-calls')->assertOk();
    }

    public function test_all_orders_come_newest_first_with_the_web_admin_filters(): void
    {
        $old = Order::factory()->status(OrderStatus::Completed)->create(['number' => 2001, 'created_at' => now()->subDays(10)]);
        $new = Order::factory()->create(['number' => 2002, 'customer_name' => 'سارة', 'customer_phone' => '0791112222']);
        $this->asStaff();

        $this->getJson('/api/v1/orders')->assertOk()
            ->assertJsonPath('data.0.id', $new->id)->assertJsonPath('data.1.id', $old->id)->assertJsonPath('meta.total', 2);
        $this->getJson('/api/v1/orders?status[]=completed')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $old->id);
        $this->getJson('/api/v1/orders?from='.now()->subDay()->toDateString())->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $new->id);
        $this->getJson('/api/v1/orders?search=0791112222')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $new->id);
        $this->getJson('/api/v1/orders?search=%232001')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $old->id);
        $this->getJson('/api/v1/orders?status[]=nope')->assertUnprocessable();
    }

    public function test_the_owner_adds_a_table_and_gets_its_qr_card(): void
    {
        $this->asOwner();

        $response = $this->postJson('/api/v1/sales-units', ['kind' => 'table', 'number' => 12])->assertCreated()
            ->assertJsonPath('data.code', SalesUnit::first()->code)
            ->assertJsonPath('data.active', true)
            ->assertJsonPath('data.can_delete', true);
        $this->assertStringContainsString('source=qr', $response->json('data.qr_url'));

        $this->postJson('/api/v1/sales-units', ['kind' => 'table', 'number' => 12])->assertUnprocessable()->assertJsonValidationErrors('number');
        $this->postJson('/api/v1/sales-units', ['kind' => 'street', 'number' => 12])->assertCreated();

        $unit = SalesUnit::where('kind', 'table')->first();
        $this->get("/api/v1/sales-units/{$unit->id}/qr")->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
        $rows = $this->getJson("/api/v1/sales-units/{$unit->id}/qr?format=rows")->assertOk()->assertJsonPath('url', $unit->qrUrl())->json('rows');
        $this->assertCount(strlen($rows[0]), $rows);
        $this->assertMatchesRegularExpression('/^[01]+$/', $rows[10]);
        $this->getJson('/api/v1/sales-units')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_a_table_with_orders_is_switched_off_not_deleted(): void
    {
        $unit = SalesUnit::factory()->create(['number' => 5]);
        Order::factory()->atTable($unit)->create();
        $this->asOwner();

        $this->patchJson("/api/v1/sales-units/{$unit->id}", ['active' => false])->assertOk()->assertJsonPath('data.active', false);
        $this->deleteJson("/api/v1/sales-units/{$unit->id}")->assertConflict();
        $this->assertTrue($unit->fresh()->exists);

        $empty = SalesUnit::factory()->create(['number' => 6]);
        $this->deleteJson("/api/v1/sales-units/{$empty->id}")->assertNoContent();
        $this->assertModelMissing($empty);
    }

    public function test_the_owner_sees_customers_with_their_orders(): void
    {
        $customer = Customer::factory()->create(['name' => 'ليث', 'phone' => '0795554444']);
        Order::factory()->count(2)->create(['customer_id' => $customer->id, 'total' => 4.5]);
        Customer::factory()->create();
        $this->asOwner();

        $this->getJson('/api/v1/customers')->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $customer->id)
            ->assertJsonPath('data.0.orders_count', 2)
            ->assertJsonPath('data.0.orders_total', 9);
        $this->getJson('/api/v1/customers?search=0795554444')->assertJsonCount(1, 'data');
        $this->getJson("/api/v1/customers/{$customer->id}")->assertOk()->assertJsonCount(2, 'data.orders');
    }

    public function test_the_owner_reads_and_deletes_contact_messages(): void
    {
        $message = ContactMessage::factory()->create();
        ContactMessage::factory()->create(['read_at' => now()]);
        $this->asOwner();

        $this->getJson('/api/v1/contact-messages')->assertOk()->assertJsonPath('unread', 1)->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/contact-messages?unread=1')->assertJsonCount(1, 'data');
        $this->postJson("/api/v1/contact-messages/{$message->id}/read")->assertOk()->assertJsonPath('data.read', true);
        $this->getJson('/api/v1/contact-messages')->assertJsonPath('unread', 0);
        $this->deleteJson("/api/v1/contact-messages/{$message->id}")->assertNoContent();
        $this->assertModelMissing($message);
    }

    public function test_payment_settings_follow_the_web_admin_rules(): void
    {
        $this->asOwner();
        $current = $this->getJson('/api/v1/settings/payments')->assertOk()->json('data');

        $off = ['payments' => ['cash' => ['enabled' => false], 'visa_on_delivery' => ['enabled' => false], 'cliq' => ['enabled' => false]]];
        $this->putJson('/api/v1/settings/payments', $off)->assertUnprocessable()->assertJsonValidationErrors('payments.cash.enabled');

        $cliq = ['payments' => ['cash' => ['enabled' => true], 'visa_on_delivery' => ['enabled' => false], 'cliq' => ['enabled' => true, 'alias' => '', 'account_name' => '']]];
        $this->putJson('/api/v1/settings/payments', $cliq)->assertUnprocessable()->assertJsonValidationErrors(['payments.cliq.alias', 'payments.cliq.account_name']);

        $cliq['payments']['cliq'] = ['enabled' => true, 'alias' => 'THELINE', 'account_name' => 'The Line'];
        $this->putJson('/api/v1/settings/payments', $cliq)->assertOk()->assertJsonPath('data.payments.cliq.alias', 'THELINE');
        $this->assertSame('THELINE', ShopSettings::current()['payments.cliq.alias']);
        $this->assertNotSame($current, ShopSettings::current());
    }

    public function test_store_and_delivery_settings_keep_numbers_and_the_band_order(): void
    {
        $this->asOwner();
        $store = $this->getJson('/api/v1/settings/storefront')->assertOk()->json('data');
        $fee = $store['sales_units']['per_person_fee'];

        $store['sales_units']['call_waiter'] = false;
        $this->putJson('/api/v1/settings/storefront', $store)->assertOk()->assertJsonPath('data.sales_units.call_waiter', false);
        $this->assertEquals($fee, ShopSettings::current()['sales_units.per_person_fee']);

        $store['contact']['email'] = 'not-an-email';
        $this->putJson('/api/v1/settings/storefront', $store)->assertUnprocessable()->assertJsonValidationErrors('contact.email');

        $delivery = $this->getJson('/api/v1/settings/delivery')->assertOk()->json('data');
        $delivery['delivery']['enabled'] = true;
        $delivery['delivery']['bands'] = [];
        $this->putJson('/api/v1/settings/delivery', $delivery)->assertUnprocessable()->assertJsonValidationErrors('delivery.enabled');

        $delivery['delivery']['bands'] = [['from' => 3, 'to' => 6, 'fee' => 2], ['from' => 0, 'to' => 4, 'fee' => 1]];
        $this->putJson('/api/v1/settings/delivery', $delivery)->assertUnprocessable()->assertJsonValidationErrors('delivery.bands');
    }

    public function test_the_minimum_order_for_delivery_is_saved_and_checked(): void
    {
        $this->asOwner();
        $delivery = $this->getJson('/api/v1/settings/delivery')->assertOk()->assertJsonPath('data.delivery.min_order', null)->json('data');

        $delivery['delivery']['min_order'] = 3.5;
        $this->putJson('/api/v1/settings/delivery', $delivery)->assertOk()->assertJsonPath('data.delivery.min_order', 3.5);
        $this->assertSame(3.5, ShopSettings::current()['delivery.min_order']);

        foreach ([100.5, -1, 'abc'] as $bad) {
            $delivery['delivery']['min_order'] = $bad;
            $this->putJson('/api/v1/settings/delivery', $delivery)->assertUnprocessable()->assertJsonValidationErrors('delivery.min_order');
        }
        $this->assertSame(3.5, ShopSettings::current()['delivery.min_order']);

        // 100 is the top; 0 and an empty box mean no minimum
        $delivery['delivery']['min_order'] = 100;
        $this->putJson('/api/v1/settings/delivery', $delivery)->assertOk()->assertJsonPath('data.delivery.min_order', 100);
        foreach ([0, '', null] as $none) {
            $delivery['delivery']['min_order'] = $none;
            $this->putJson('/api/v1/settings/delivery', $delivery)->assertOk()->assertJsonPath('data.delivery.min_order', null);
        }
    }

    public function test_bands_with_a_gap_are_saved_and_the_answer_warns(): void
    {
        $this->asOwner();
        $delivery = $this->getJson('/api/v1/settings/delivery')->assertOk()->assertJsonMissingPath('warnings')->json('data');

        $delivery['delivery']['bands'] = [['from' => 0, 'to' => 3, 'fee' => 1], ['from' => 5, 'to' => 7, 'fee' => 2]];
        $this->putJson('/api/v1/settings/delivery', $delivery)->assertOk()
            ->assertJsonPath('data.delivery.bands.1.from', 5)
            ->assertJsonPath('warnings', ['تنبيه: العناوين بين 3 و5 كم لن يتوفر لها توصيل.']);
        $this->getJson('/api/v1/settings/delivery')->assertOk()->assertJsonCount(1, 'warnings');

        $delivery['delivery']['bands'] = [['from' => 1, 'to' => 3, 'fee' => 1]];
        $this->putJson('/api/v1/settings/delivery', $delivery)->assertOk()
            ->assertJsonPath('warnings', ['تنبيه: العناوين بين 0 و1 كم لن يتوفر لها توصيل.']);

        $delivery['delivery']['bands'] = [['from' => 0, 'to' => 3, 'fee' => 1], ['from' => 3, 'to' => 7, 'fee' => 2]];
        $this->putJson('/api/v1/settings/delivery', $delivery)->assertOk()->assertJsonMissingPath('warnings');
    }

    public function test_an_unknown_settings_page_is_not_found(): void
    {
        $this->asOwner();

        $this->getJson('/api/v1/settings/secrets')->assertNotFound();
    }
}
