<?php

namespace Tests\Feature\Shop;

use App\Enums\OrderStatus;
use App\Http\Middleware\ReadOnlySession;
use App\Livewire\Ops\Board;
use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use App\Models\WaiterCall;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\NullSessionHandler;
use Illuminate\Session\Store;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Protocol Step 8: the customer's order status is live on every page (GET /live/orders, polled by
 * resources/js/orders-live.js), and the team's board tells new orders and waiter calls apart for their sounds.
 */
class LiveOrdersTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_gets_nothing_and_no_polling(): void
    {
        $this->getJson('/live/orders')->assertOk()->assertExactJson(['orders' => [], 'poll_seconds' => null]);
    }

    public function test_the_customer_sees_only_their_own_open_orders(): void
    {
        $mine = Order::factory()->create();
        Order::factory()->create(); // another customer's

        $this->withSession(['customer_id' => $mine->customer_id])->getJson('/live/orders')
            ->assertOk()
            ->assertJsonCount(1, 'orders')
            ->assertJsonPath('orders.0.reference', $mine->reference)
            ->assertJsonPath('orders.0.status', 'pending')
            ->assertJsonPath('orders.0.open', true)
            ->assertJsonPath('orders.0.url', route('orders.show', $mine))
            ->assertJsonPath('poll_seconds', 4);
    }

    public function test_every_move_changes_the_stamp_and_a_cancel_carries_its_reason(): void
    {
        $order = Order::factory()->create();
        $team = User::factory()->staff()->create();
        $ask = fn () => $this->withSession(['customer_id' => $order->customer_id])->getJson('/live/orders')->json('orders.0');

        $first = $ask();
        $order->moveTo(OrderStatus::Confirmed, $team);
        $accepted = $ask();
        $this->assertNotSame($first['stamp'], $accepted['stamp']);
        $this->assertSame(OrderStatus::Confirmed->label(), $accepted['status_label']);
        $this->assertSame('✅', $accepted['status_icon']);

        $order->moveTo(OrderStatus::Cancelled, $team, 'Out of milk');
        $cancelled = $ask();
        $this->assertNotSame($accepted['stamp'], $cancelled['stamp']);
        $this->assertSame('Out of milk', $cancelled['cancel_reason']);
        $this->assertFalse($cancelled['open']);
    }

    public function test_polling_stops_when_no_order_is_open_but_the_last_change_still_shows(): void
    {
        $order = Order::factory()->status(OrderStatus::Completed)->create();

        $this->withSession(['customer_id' => $order->customer_id])->getJson('/live/orders')
            ->assertJsonCount(1, 'orders')
            ->assertJsonPath('poll_seconds', null);

        $this->travel(31)->minutes();
        $this->withSession(['customer_id' => $order->customer_id])->getJson('/live/orders')->assertJsonCount(0, 'orders');
    }

    public function test_the_endpoint_never_writes_the_session(): void
    {
        $request = Request::create('/live/orders');
        $session = new Store('test', new ArraySessionHandler(10));
        $request->setLaravelSession($session);

        (new ReadOnlySession)->handle($request, fn () => response('ok'));

        $this->assertInstanceOf(NullSessionHandler::class, $session->getHandler());
    }

    public function test_pages_poll_only_for_a_signed_in_customer(): void
    {
        // The URL sits in the page's config inside JSON.parse('…'), where "/" is escaped one or more times
        $pattern = '#live[\\\\/]+orders#';
        $this->assertDoesNotMatchRegularExpression($pattern, $this->get('/menu')->getContent());

        $customer = Customer::factory()->create();
        $this->assertMatchesRegularExpression($pattern, $this->withSession(['customer_id' => $customer->id])->get('/menu')->getContent());
    }

    public function test_the_order_page_redraws_on_a_change_instead_of_polling_itself(): void
    {
        $order = Order::factory()->create();

        $this->withSession(['customer_id' => $order->customer_id])->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('data-live-order="'.$order->reference.'"', false)
            ->assertDontSee('wire:poll', false);
    }

    public function test_my_orders_marks_each_order_for_the_live_status(): void
    {
        $order = Order::factory()->create();

        $this->withSession(['customer_id' => $order->customer_id])->get('/orders')
            ->assertSee('data-live-ref="'.$order->reference.'"', false)
            ->assertSee('data-live-pill', false);
    }

    public function test_the_board_counts_orders_and_waiter_calls_apart_for_their_sounds(): void
    {
        Order::factory()->count(2)->create();
        WaiterCall::factory()->create();
        $this->actingAs(User::factory()->staff()->create());

        Livewire::test(Board::class)
            ->assertSeeHtml('data-orders="2"')
            ->assertSeeHtml('data-calls="1"');
    }
}
