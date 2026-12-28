<?php

namespace Tests\Feature\Shop;

use App\Enums\OrderStatus;
use App\Filament\Resources\OrderRatings\OrderRatingResource;
use App\Livewire\OrderTracker;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderRating;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

/** FEATURE-REVIEW item 4: "rate your order", one rating per completed order, for the shop only. */
class OrderRatingTest extends TestCase
{
    use RefreshDatabase;

    private function completed(): Order
    {
        return Order::factory()->status(OrderStatus::Completed)->create();
    }

    public function test_the_customer_rates_a_completed_order_once(): void
    {
        $order = $this->completed();
        session(['customer_id' => $order->customer_id]);

        Livewire::test(OrderTracker::class, ['order' => $order])
            ->assertSee(__('orders.rating.title'))
            ->call('rate')->assertHasErrors('stars')
            ->set('stars', 2)->set('reasons', ['speed', 'nonsense'])->call('rate')->assertHasErrors('reasons.1')
            ->set('reasons', ['speed'])->set('comment', 'Took long')->call('rate')->assertHasNoErrors()
            ->assertSee(__('orders.rating.thanks'))
            ->assertDontSee(__('orders.rating.send'))
            ->set('stars', 5)->call('rate');

        $this->assertSame(1, OrderRating::count());
        $rating = OrderRating::first();
        $this->assertSame([2, ['speed'], 'Took long', $order->customer_id], [$rating->stars, $rating->reasons, $rating->comment, $rating->customer_id]);
        $this->assertTrue($rating->isLow());
    }

    public function test_an_open_order_cannot_be_rated(): void
    {
        $order = Order::factory()->create(); // pending
        session(['customer_id' => $order->customer_id]);

        Livewire::test(OrderTracker::class, ['order' => $order])
            ->assertDontSee(__('orders.rating.title'))
            ->set('stars', 5)->call('rate');

        $this->assertSame(0, OrderRating::count());
    }

    public function test_only_the_orders_own_customer_can_rate(): void
    {
        $order = $this->completed();

        $this->assertFalse($order->canBeRatedBy(Customer::factory()->create()));
        $this->assertFalse($order->canBeRatedBy(null));
        $this->assertTrue($order->canBeRatedBy($order->customer));
    }

    public function test_my_orders_invites_a_rating_for_completed_orders(): void
    {
        $order = $this->completed();

        $this->withSession(['customer_id' => $order->customer_id])->get('/orders')->assertSee(__('orders.rating.rate_it'));

        OrderRating::create(['order_id' => $order->id, 'customer_id' => $order->customer_id, 'stars' => 5]);
        $this->withSession(['customer_id' => $order->customer_id])->get('/orders')->assertDontSee(__('orders.rating.rate_it'));
    }

    public function test_the_owner_reads_ratings_in_the_admin_and_staff_cannot(): void
    {
        Filament::setCurrentPanel('admin');
        $order = $this->completed();
        OrderRating::create(['order_id' => $order->id, 'customer_id' => $order->customer_id, 'stars' => 1, 'reasons' => ['taste'], 'comment' => 'Cold coffee']);

        $this->actingAs(User::factory()->owner()->create())->get(OrderRatingResource::getUrl('index'))
            ->assertOk()->assertSee('Cold coffee')->assertSee(__('orders.rating.reasons.taste'));
        $this->actingAs(User::factory()->staff()->create())->get(OrderRatingResource::getUrl('index'))->assertForbidden();
    }

    public function test_the_app_lists_ratings_with_the_30_day_average_for_the_owner_only(): void
    {
        foreach ([5, 4, 1] as $stars) {
            $order = $this->completed();
            OrderRating::create(['order_id' => $order->id, 'customer_id' => $order->customer_id, 'stars' => $stars]);
        }

        Sanctum::actingAs(User::factory()->owner()->create());
        $this->getJson('/api/v1/ratings')->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('last_30_days.average', 3.3)
            ->assertJsonPath('last_30_days.low', 1);
        $this->getJson('/api/v1/ratings?low=1')->assertJsonCount(1, 'data')->assertJsonPath('data.0.stars', 1);

        Sanctum::actingAs(User::factory()->staff()->create());
        $this->getJson('/api/v1/ratings')->assertForbidden();
    }
}
