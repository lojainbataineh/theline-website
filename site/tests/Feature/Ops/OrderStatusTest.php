<?php

namespace Tests\Feature\Ops;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class OrderStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_delivery_order_goes_through_every_status(): void
    {
        $order = Order::factory()->delivery()->create();
        $team = User::factory()->staff()->create();

        foreach ([OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Ready, OrderStatus::OnTheWay, OrderStatus::Completed] as $status) {
            $order->moveTo($status, $team);
        }

        $this->assertSame(OrderStatus::Completed, $order->fresh()->status);
        $this->assertSame(
            ['confirmed', 'processing', 'ready', 'on_the_way', 'completed'],
            $order->statusChanges()->get()->map(fn ($change) => $change->to_status->value)->all(),
        );
        $this->assertSame($team->id, $order->statusChanges()->first()->user_id);
    }

    public function test_pickup_and_table_orders_skip_on_the_way(): void
    {
        $order = Order::factory()->atTable()->status(OrderStatus::Ready)->create();

        $this->assertSame(OrderStatus::Completed, $order->status->next($order->channel));
        $this->expectException(InvalidArgumentException::class);
        $order->moveTo(OrderStatus::OnTheWay);
    }

    public function test_a_status_cannot_be_skipped(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Order::factory()->create()->moveTo(OrderStatus::Ready);
    }

    public function test_cancelling_needs_a_reason(): void
    {
        $order = Order::factory()->status(OrderStatus::Processing)->create();

        try {
            $order->moveTo(OrderStatus::Cancelled, null, ' ');
            $this->fail('Cancelled without a reason');
        } catch (InvalidArgumentException) {
            $this->assertSame(OrderStatus::Processing, $order->fresh()->status);
        }

        $order->moveTo(OrderStatus::Cancelled, null, 'Customer asked');
        $this->assertSame('Customer asked', $order->fresh()->cancelReason());
    }

    public function test_finished_orders_stay_finished(): void
    {
        $order = Order::factory()->status(OrderStatus::Completed)->create();

        $this->expectException(InvalidArgumentException::class);
        $order->moveTo(OrderStatus::Cancelled, null, 'Too late');
    }
}
