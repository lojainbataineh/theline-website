<?php

namespace Tests\Feature\Shop;

use App\Enums\OrderStatus;
use App\Livewire\OrderTracker;
use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** FEATURE-REVIEW item 7: the customer cancels their order before the shop accepts it, and only then. */
class CustomerCancelTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_customer_cancels_a_pending_order_with_a_reason(): void
    {
        $order = Order::factory()->create();
        session(['customer_id' => $order->customer_id]);

        Livewire::test(OrderTracker::class, ['order' => $order])
            ->assertSee(__('orders.cancel_self.button'))
            ->set('cancelOpen', true)
            ->set('cancelReason', 'Ordered twice')
            ->call('cancel')
            ->assertSee(__('orders.cancelled_l'))
            ->assertSee('Ordered twice');

        $order->refresh()->load('statusChanges');
        $this->assertSame(OrderStatus::Cancelled, $order->status);
        $change = $order->statusChanges->last();
        $this->assertNull($change->user_id); // the customer, not a team member
        $this->assertSame('Ordered twice', $order->cancelReason());
    }

    public function test_without_a_reason_the_history_says_the_customer_cancelled(): void
    {
        $order = Order::factory()->create(['locale' => 'ar']);
        session(['customer_id' => $order->customer_id]);

        Livewire::test(OrderTracker::class, ['order' => $order])->call('cancel');

        $this->assertSame(__('orders.cancel_self.default_reason', [], 'ar'), $order->refresh()->cancelReason());
    }

    public function test_an_accepted_order_cannot_be_cancelled_by_the_customer(): void
    {
        $order = Order::factory()->create();
        session(['customer_id' => $order->customer_id]);
        $tracker = Livewire::test(OrderTracker::class, ['order' => $order])->set('cancelOpen', true);

        // The shop accepts a moment before the customer's tap
        $order->moveTo(OrderStatus::Confirmed, User::factory()->staff()->create());

        $tracker->call('cancel')
            ->assertSee(__('orders.cancel_self.too_late'))
            ->assertDontSee(__('orders.cancel_self.button'));

        $this->assertSame(OrderStatus::Confirmed, $order->refresh()->status);
        $this->assertFalse($order->cancelByCustomer());
    }

    public function test_another_customer_cannot_cancel(): void
    {
        $order = Order::factory()->create();
        session(['customer_id' => $order->customer_id]);
        $tracker = Livewire::test(OrderTracker::class, ['order' => $order]);

        session(['customer_id' => Customer::factory()->create()->id]);
        $tracker->call('cancel');

        $this->assertSame(OrderStatus::Pending, $order->refresh()->status);
    }

    public function test_a_cancelled_order_leaves_the_team_s_new_orders(): void
    {
        $order = Order::factory()->create();

        $this->assertTrue($order->cancelByCustomer('Changed my mind'));
        $this->actingAs(User::factory()->staff()->create());

        Livewire::test(\App\Livewire\Ops\Board::class)->assertSeeHtml('data-orders="0"');
    }
}
