<?php

namespace Tests\Feature\Shop;

use App\Enums\OrderStatus;
use App\Livewire\OrderTracker;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\SalesUnit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OrderTrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_my_orders_lists_only_my_orders(): void
    {
        $me = Customer::factory()->create();
        $mine = Order::factory()->for($me)->create(['number' => 1001]);
        OrderLine::factory()->for($mine)->create(['qty' => 3]);
        Order::factory()->create(['number' => 1002]);

        $this->withSession(['customer_id' => $me->id])
            ->get('/orders')
            ->assertOk()
            ->assertSee('#1001')
            ->assertDontSee('#1002')
            ->assertSee(__('orders.items').': 3');
    }

    public function test_my_orders_asks_a_guest_to_sign_in(): void
    {
        $this->get('/orders')->assertOk()->assertSee(__('orders.signin_first'));
    }

    public function test_only_the_customer_can_open_an_order(): void
    {
        $order = Order::factory()->create();

        $this->get(route('orders.show', $order))->assertNotFound();
        $this->withSession(['customer_id' => Customer::factory()->create()->id])->get(route('orders.show', $order))->assertNotFound();
        $this->withSession(['customer_id' => $order->customer_id])->get(route('orders.show', $order))->assertOk();
    }

    public function test_the_tracker_follows_the_status(): void
    {
        $order = Order::factory()->create();
        session(['customer_id' => $order->customer_id]);

        $tracker = Livewire::test(OrderTracker::class, ['order' => $order])->assertSee(OrderStatus::Pending->label());

        $order->moveTo(OrderStatus::Confirmed, User::factory()->staff()->create());

        // orders-live.js sends "order-changed" when the server reports a change (protocol Step 8)
        $tracker->dispatch('order-changed')->assertSeeHtml('st-pill st-confirmed');
    }

    public function test_on_the_way_is_a_delivery_step_only(): void
    {
        $delivery = Order::factory()->delivery()->create();
        $pickup = Order::factory()->create(['customer_id' => $delivery->customer_id]);
        session(['customer_id' => $delivery->customer_id]);

        Livewire::test(OrderTracker::class, ['order' => $delivery])->assertSee(__('orders.times.step.on_the_way'));
        Livewire::test(OrderTracker::class, ['order' => $pickup])->assertDontSee(__('orders.times.step.on_the_way'));
    }

    public function test_a_table_order_shows_the_table_and_the_per_person_fee(): void
    {
        $order = Order::factory()->atTable(SalesUnit::factory()->create(['number' => 7]), people: 2)->create(['subtotal' => 9.0, 'total' => 10.0]);
        session(['customer_id' => $order->customer_id]);

        Livewire::test(OrderTracker::class, ['order' => $order])
            ->assertSee('طاولة 7 (#7)')
            ->assertSee(__('orders.person_fee'))
            ->assertSee('1.00 د.أ')
            ->assertSee('10.00 د.أ');
    }

    public function test_the_header_links_to_my_orders(): void
    {
        $this->get('/menu')->assertSee(route('orders.index'));
    }

    public function test_a_cancelled_order_shows_the_reason(): void
    {
        $order = Order::factory()->create();
        $order->moveTo(OrderStatus::Cancelled, User::factory()->staff()->create(), 'Out of milk');

        $this->withSession(['customer_id' => $order->customer_id])
            ->get(route('orders.show', $order))
            ->assertSee(__('orders.cancelled_l'))
            ->assertSee('Out of milk');
    }
}
