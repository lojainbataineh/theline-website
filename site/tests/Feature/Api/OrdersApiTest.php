<?php

namespace Tests\Feature\Api;

use App\Enums\OrderStatus;
use App\Livewire\Ops\Board;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\SalesUnit;
use App\Models\User;
use App\Models\WaiterCall;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

class OrdersApiTest extends TestCase
{
    use RefreshDatabase;

    private User $team;

    protected function setUp(): void
    {
        parent::setUp();

        $this->team = User::factory()->staff()->create(['name' => 'Rami']);
        Sanctum::actingAs($this->team, ['ops']);
        $this->withHeader('Accept-Language', 'ar');
    }

    public function test_live_lists_pending_and_working_orders_and_waiter_calls(): void
    {
        $new = Order::factory()->atTable(SalesUnit::factory()->create(['number' => 7]), people: 2)->create(['number' => 1001]);
        OrderLine::factory()->for($new)->create([
            'qty' => 2, 'name_ar' => 'لاتيه', 'name_en' => 'Latte', 'note' => 'سكر خفيف',
            'options' => [['group_ar' => 'إضافات', 'group_en' => "Extra's", 'name_ar' => 'كراميل', 'name_en' => 'Caramel', 'price' => 0]],
        ]);
        Order::factory()->status(OrderStatus::Processing)->create(['number' => 1002]);
        Order::factory()->status(OrderStatus::Completed)->create(['number' => 1003]);
        WaiterCall::factory()->create(['note' => 'Bill please']);

        $this->getJson('/api/v1/live')
            ->assertOk()
            ->assertJsonPath('receiving', true)
            ->assertJsonPath('counts', ['pending' => 1, 'working' => 1, 'waiter_calls' => 1])
            ->assertJsonPath('pending.0.number', 1001)
            ->assertJsonPath('pending.0.place', 'طاولة 7 (#7)')
            ->assertJsonPath('pending.0.next_status', 'confirmed')
            ->assertJsonPath('pending.0.next_label', 'قبول')
            ->assertJsonPath('pending.0.lines.0.qty', 2)
            ->assertJsonPath('pending.0.sales_unit.people', 2)
            ->assertJsonPath('pending.0.totals.person_fee', 1)
            ->assertJsonPath('pending.0.lines.0.options.0.name', 'كراميل')
            ->assertJsonPath('pending.0.lines.0.note', 'سكر خفيف')
            ->assertJsonPath('working.0.number', 1002)
            ->assertJsonPath('working.0.next_status', 'ready')
            ->assertJsonPath('waiter_calls.0.note', 'Bill please')
            ->assertJsonPath('poll_seconds', 5)
            ->assertJsonMissing(['number' => 1003]);

        $this->getJson('/api/v1/live', ['Accept-Language' => 'en'])
            ->assertJsonPath('pending.0.place', 'Table 7 (#7)')
            ->assertJsonPath('pending.0.next_label', 'Accept')
            ->assertJsonPath('pending.0.lines.0.options.0.name', 'Caramel');
    }

    public function test_the_app_and_the_live_screen_show_the_same_orders(): void
    {
        $orders = collect([
            Order::factory()->create(),
            Order::factory()->status(OrderStatus::Confirmed)->create(),
            Order::factory()->status(OrderStatus::Ready)->create(),
        ]);
        Order::factory()->status(OrderStatus::Cancelled)->create();

        $api = $this->getJson('/api/v1/live')->assertOk();
        $board = Livewire::actingAs($this->team)->test(Board::class);

        $apiNumbers = collect([...$api->json('pending'), ...$api->json('working')])->pluck('number')->sort()->values()->all();
        $this->assertSame($orders->pluck('number')->sort()->values()->all(), $apiNumbers);

        foreach ($orders as $order) {
            $board->assertSee('#'.$order->number);
        }
    }

    public function test_order_details_include_the_address_and_history(): void
    {
        $order = Order::factory()->delivery(6, 3)->create();
        $order->statusChanges()->create(['to_status' => 'pending']);

        $this->getJson('/api/v1/orders/'.$order->reference)
            ->assertOk()
            ->assertJsonPath('data.channel', 'delivery')
            ->assertJsonPath('data.address.distance_km', 6)
            ->assertJsonPath('data.address.map_url', 'https://www.google.com/maps/search/?api=1&query='.rawurlencode('Line Building, Al-Madina Al-Munawara St, Irbid, Jordan'))
            ->assertJsonPath('data.totals.delivery_fee', 3)
            ->assertJsonPath('data.history.0.status', 'pending')
            ->assertJsonPath('data.history.0.by', null);
    }

    public function test_accept_confirms_and_records_who(): void
    {
        $order = Order::factory()->create();

        $this->postJson("/api/v1/orders/{$order->reference}/accept")
            ->assertOk()
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.next_status', 'processing')
            ->assertJsonPath('data.history.0.by', 'Rami');

        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);
    }

    public function test_status_moves_one_step_at_a_time(): void
    {
        $order = Order::factory()->delivery()->status(OrderStatus::Confirmed)->create();

        $this->postJson("/api/v1/orders/{$order->reference}/status", ['status' => 'ready'])->assertConflict()
            ->assertJsonPath('order.status', 'confirmed');

        foreach (['processing', 'ready', 'on_the_way', 'completed'] as $status) {
            $this->postJson("/api/v1/orders/{$order->reference}/status", ['status' => $status])->assertOk()->assertJsonPath('data.status', $status);
        }

        $this->postJson("/api/v1/orders/{$order->reference}/status", ['status' => 'pending'])->assertUnprocessable();
        $this->postJson("/api/v1/orders/{$order->reference}/status", ['status' => 'cancelled'])->assertUnprocessable();
    }

    public function test_pickup_orders_have_no_on_the_way(): void
    {
        $order = Order::factory()->status(OrderStatus::Ready)->create();

        $this->postJson("/api/v1/orders/{$order->reference}/status", ['status' => 'on_the_way'])->assertConflict();
        $this->postJson("/api/v1/orders/{$order->reference}/status", ['status' => 'completed'])->assertOk();
    }

    public function test_cancel_needs_a_reason(): void
    {
        $order = Order::factory()->status(OrderStatus::Processing)->create();

        $this->postJson("/api/v1/orders/{$order->reference}/cancel")->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->postJson("/api/v1/orders/{$order->reference}/cancel", ['reason' => 'خلص الحليب'])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.can_cancel', false);

        $this->assertSame('خلص الحليب', $order->fresh()->cancelReason());
    }

    public function test_a_second_device_gets_a_conflict_with_the_fresh_order(): void
    {
        $order = Order::factory()->create();

        // Another team member accepts and starts the order on the live screen
        $other = User::factory()->staff()->create(['name' => 'Lina']);
        Livewire::actingAs($other)->test(Board::class)->call('accept', $order->id)->call('advance', $order->id);
        $this->assertSame(OrderStatus::Processing, $order->fresh()->status);

        // This phone still shows it as new: accept, and the old next step, both come back with the fresh order
        Sanctum::actingAs($this->team, ['ops']);
        $this->postJson("/api/v1/orders/{$order->reference}/accept")
            ->assertConflict()
            ->assertJsonPath('message', __('admin.order.stale', ['n' => $order->number], 'ar'))
            ->assertJsonPath('order.status', 'processing')
            ->assertJsonPath('order.status_label', __('orders.status.processing', [], 'ar'))
            ->assertJsonPath('order.next_status', 'ready')
            ->assertJsonPath('order.history.1.by', 'Lina');

        $this->postJson("/api/v1/orders/{$order->reference}/status", ['status' => 'processing'])
            ->assertConflict()
            ->assertJsonPath('order.status', 'processing');

        // Nothing changed and no history row was added by the stale taps
        $this->assertSame(2, $order->statusChanges()->count());
        $this->postJson("/api/v1/orders/{$order->reference}/status", ['status' => 'ready'])->assertOk();
    }

    public function test_a_cancel_after_another_device_finished_the_order_is_refused(): void
    {
        $order = Order::factory()->status(OrderStatus::Ready)->create();
        $order->moveTo(OrderStatus::Completed, User::factory()->staff()->create());

        $this->postJson("/api/v1/orders/{$order->reference}/cancel", ['reason' => 'الزبون ما إجا'])
            ->assertConflict()
            ->assertJsonPath('order.status', 'completed')
            ->assertJsonPath('order.can_cancel', false);
    }

    public function test_the_cliq_receipt_downloads_with_the_token(): void
    {
        Storage::fake('local');
        $path = UploadedFile::fake()->image('r.jpg')->store('receipts', 'local');
        $order = Order::factory()->cliq($path)->create();

        $this->getJson('/api/v1/live')->assertJsonPath('pending.0.payment.status', 'awaiting_review')
            ->assertJsonPath('pending.0.payment.receipt_url', route('api.v1.orders.receipt', $order));
        $this->get('/api/v1/orders/'.$order->reference.'/receipt')->assertOk();
    }

    public function test_today_lists_every_order_of_the_day_with_totals(): void
    {
        Order::factory()->create(['number' => 1001, 'total' => 5]);
        Order::factory()->status(OrderStatus::Completed)->create(['number' => 1002, 'total' => 7.5]);
        Order::factory()->status(OrderStatus::Cancelled)->create(['number' => 1003, 'total' => 9]);
        Order::factory()->create(['number' => 1000, 'created_at' => now()->subDay()]);

        $this->getJson('/api/v1/orders/today')
            ->assertOk()
            ->assertJsonPath('date', today()->toDateString())
            ->assertJsonPath('summary', ['orders' => 2, 'cancelled' => 1, 'open' => 1, 'sales' => 12.5])
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.number', 1003)
            ->assertJsonMissing(['number' => 1000]);
    }

    public function test_an_unknown_order_is_404(): void
    {
        $this->getJson('/api/v1/orders/nope')->assertNotFound();
    }
}
