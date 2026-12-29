<?php

namespace Tests\Feature\Shop;

use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Enums\ShopState;
use App\Livewire\Checkout;
use App\Livewire\Ops\Board;
use App\Livewire\OrderTracker;
use App\Models\Order;
use App\Models\Product;
use App\Models\SalesUnit;
use App\Models\User;
use App\Shop\Cart;
use App\Shop\Maps\DrivingDistance;
use App\Shop\OrderTimes;
use App\Shop\ShopStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Order times and the tracking page (protocol Step 10, item 12): the slowest item decides, an item without a time
 * takes the default, busy minutes and delivery driving are added, the team accepts with its own minutes and moves the
 * time with −5 / +5 into the history, a late order never shows a negative time, and each channel has its own words.
 */
class OrderTimesTest extends TestCase
{
    use RefreshDatabase;

    private const PIN = ['lat' => 32.5500, 'lng' => 35.8500];

    public function test_the_slowest_item_decides(): void
    {
        $quick = Product::factory()->create(['prep_time_min' => 3]);
        $slow = Product::factory()->create(['prep_time_min' => 12]);

        $this->assertSame(12, OrderTimes::quote([$quick, $slow], OrderChannel::Pickup)['total']);
    }

    public function test_an_item_without_a_time_takes_the_default_setting(): void
    {
        config(['shop.times.item_minutes' => 7]);
        $untimed = Product::factory()->create(['prep_time_min' => null]);
        $quick = Product::factory()->create(['prep_time_min' => 3]);

        $this->assertSame(7, OrderTimes::quote([$untimed, $quick], OrderChannel::Table)['total']);
    }

    public function test_the_busy_minutes_are_added_and_the_order_keeps_them(): void
    {
        ShopStatus::change(ShopState::Busy, User::factory()->staff()->create(), 'ops', 20, 30);
        app(Cart::class)->add(Product::factory()->create(['prep_time_min' => 5])->id, 1);

        $this->signedIn()->assertSee(__('orders.times.estimate_ready', ['n' => 25]))
            ->set('acceptTerms', true)->call('placeOrder')->assertHasNoErrors();

        $order = Order::first();
        $this->assertSame([25, 25, null], [$order->prep_minutes, $order->estimate_minutes, $order->drive_minutes]);
        $this->assertEqualsWithDelta(25 * 60, now()->diffInSeconds($order->promised_at), 5);
    }

    public function test_delivery_adds_google_driving_minutes_and_the_handover(): void
    {
        $this->deliveryOn();
        Http::fake([DrivingDistance::ENDPOINT => Http::response(['routes' => [['distanceMeters' => 4200, 'duration' => '660s']]])]);
        app(Cart::class)->add(Product::factory()->create(['prep_time_min' => 5])->id, 1);

        $this->placeDelivery();

        // 5 kitchen + 11 driving (660 s) + 5 handover
        $order = Order::first();
        $this->assertSame([21, 11], [$order->estimate_minutes, $order->drive_minutes]);
        $this->assertArrayNotHasKey('minutes', $order->address);
    }

    public function test_delivery_without_a_key_uses_minutes_per_km(): void
    {
        $this->deliveryOn();
        config(['services.google_maps.server_key' => null, 'shop.times.minutes_per_km' => 3, 'shop.times.handover_minutes' => 4]);
        Http::fake();
        app(Cart::class)->add(Product::factory()->create(['prep_time_min' => 5])->id, 1);

        $this->placeDelivery();

        $order = Order::first();
        $km = (float) $order->distance_km;
        $this->assertSame((int) ceil($km * 3), $order->drive_minutes);
        $this->assertSame(5 + (int) ceil($km * 3) + 4, $order->estimate_minutes);
        Http::assertNothingSent();
    }

    public function test_the_team_accepts_with_changed_minutes_on_the_live_screen(): void
    {
        $staff = User::factory()->staff()->create();
        $order = Order::factory()->create(['prep_minutes' => 10, 'estimate_minutes' => 10]);

        Livewire::actingAs($staff)->test(Board::class)
            ->assertSee(__('ops.time.minutes', ['n' => 10]))
            ->call('stepAccept', $order->id, 1)
            ->call('stepAccept', $order->id, 1)
            ->assertSee(__('ops.time.minutes', ['n' => 20]))
            ->call('accept', $order->id);

        $order->refresh()->load('statusChanges');
        $this->assertSame(OrderStatus::Confirmed, $order->status);
        $this->assertSame(20, $order->prep_minutes);
        $this->assertEqualsWithDelta(20 * 60, now()->diffInSeconds($order->promised_at), 5);
        $this->assertSame(20, $order->statusChanges->last()->minutes);
    }

    public function test_minus_and_plus_five_later_move_the_time_and_go_into_the_history(): void
    {
        $staff = User::factory()->staff()->create();
        $order = Order::factory()->create(['estimate_minutes' => 10]);
        $order->moveTo(OrderStatus::Confirmed, $staff);
        $promised = $order->fresh()->promised_at;

        Livewire::actingAs($staff)->test(Board::class)
            ->call('shiftTime', $order->id, 1)
            ->call('shiftTime', $order->id, 1)
            ->call('shiftTime', $order->id, -1);

        $order->refresh()->load('statusChanges');
        $this->assertSame(OrderStatus::Confirmed, $order->status, 'A time change keeps the status.');
        $this->assertTrue($promised->copy()->addMinutes(5)->equalTo($order->promised_at));
        $changes = $order->statusChanges->filter->isTimeChange()->values();
        $this->assertSame([5, 5, -5], $changes->pluck('minutes')->all());
        $this->assertSame($staff->id, $changes->first()->user_id);
        $this->assertStringContainsString('+5', $changes->first()->label('ar'));

        // The customer's live data carries the new time
        session(['customer_id' => $order->customer_id]);
        $this->getJson(route('orders.live'))->assertJsonPath('orders.0.promised_clock', OrderTimes::clock($order->promised_at));
    }

    public function test_a_pending_order_cannot_move_its_time(): void
    {
        $order = Order::factory()->create();

        $before = $order->statusChanges()->count();

        $this->assertFalse($order->shiftTime(5, User::factory()->staff()->create()));
        $this->assertSame($before, $order->statusChanges()->count(), 'Nothing was written.');
    }

    public function test_a_late_order_shows_no_negative_time(): void
    {
        $order = Order::factory()->create(['estimate_minutes' => 10]);
        $order->moveTo(OrderStatus::Confirmed, User::factory()->staff()->create());
        $this->travel(40)->minutes();
        session(['customer_id' => $order->customer_id]);

        $order->refresh();
        $this->assertTrue(OrderTimes::isLate($order));
        $this->assertSame(0, OrderTimes::minutesLeft($order));

        Livewire::test(OrderTracker::class, ['order' => $order])
            ->assertSee(__('orders.times.late'))
            ->assertSeeHtml('st-pill st-confirmed')
            ->assertDontSee('−')
            ->assertDontSee('-10');
    }

    public function test_the_order_page_shows_the_time_first_then_a_range_close_to_it(): void
    {
        $order = Order::factory()->create(['estimate_minutes' => 30]);
        $order->moveTo(OrderStatus::Confirmed, User::factory()->staff()->create(), minutes: 30);
        session(['customer_id' => $order->customer_id]);

        Livewire::test(OrderTracker::class, ['order' => $order])
            ->assertSee(__('orders.times.ready_at', ['t' => OrderTimes::clock($order->fresh()->promised_at)]))
            ->assertSee(__('orders.times.line.confirmed'))
            ->assertSeeHtml('images/stages/preparing.svg');

        $this->travel(22)->minutes();
        Livewire::test(OrderTracker::class, ['order' => $order])->assertSee(__('orders.times.within', ['a' => 5, 'b' => 10]));
    }

    public function test_each_channel_has_its_own_words(): void
    {
        $table = Order::factory()->atTable(SalesUnit::factory()->create())->status(OrderStatus::Ready)->create();
        $pickup = Order::factory()->status(OrderStatus::Ready)->create(['customer_id' => $table->customer_id]);
        $delivery = Order::factory()->delivery()->status(OrderStatus::OnTheWay)->create(['customer_id' => $table->customer_id]);
        session(['customer_id' => $table->customer_id]);

        Livewire::test(OrderTracker::class, ['order' => $table])->assertSee('بنجيبلك طلبك عالطاولة')->assertSeeHtml('images/stages/ready.svg');
        Livewire::test(OrderTracker::class, ['order' => $pickup])->assertSee('جاهز للاستلام')->assertDontSee('بالطريق');
        Livewire::test(OrderTracker::class, ['order' => $delivery])->assertSee('بالطريق')->assertSeeHtml('images/stages/on-the-way.svg');
    }

    public function test_a_missing_picture_shows_the_logo(): void
    {
        $order = Order::factory()->status(OrderStatus::Completed)->create();
        session(['customer_id' => $order->customer_id]);
        $file = public_path('images/stages/delivered.svg');
        rename($file, $file.'.bak');

        try {
            Livewire::test(OrderTracker::class, ['order' => $order])->assertSeeHtml('images/brand-mark.png');
        } finally {
            rename($file.'.bak', $file);
        }
    }

    public function test_the_api_gives_the_time_fields_and_takes_the_minutes(): void
    {
        $staff = User::factory()->staff()->create();
        Sanctum::actingAs($staff, ['ops']);
        $order = Order::factory()->create(['prep_minutes' => 10, 'estimate_minutes' => 10, 'drive_minutes' => null]);

        $this->getJson("/api/v1/orders/{$order->reference}")->assertOk()
            ->assertJsonPath('data.prep_minutes', 10)
            ->assertJsonPath('data.time.accept_minutes', 10)
            ->assertJsonPath('data.time.can_change', false)
            ->assertJsonPath('data.time.step', 5);

        $this->postJson("/api/v1/orders/{$order->reference}/accept", ['minutes' => 15])->assertOk()
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.prep_minutes', 15)
            ->assertJsonPath('data.time.minutes_left', 15)
            ->assertJsonPath('data.time.can_change', true);

        $this->postJson("/api/v1/orders/{$order->reference}/time", ['change' => 7])->assertUnprocessable();
        $history = $this->postJson("/api/v1/orders/{$order->reference}/time", ['change' => 5])->assertOk()
            ->assertJsonPath('data.time.minutes_left', 20)
            ->json('data.history');
        $this->assertSame(['time', 5, 'confirmed'], [end($history)['kind'], end($history)['minutes'], end($history)['status']]);
        $this->assertSame([15, 'status'], [$history[0]['minutes'], $history[0]['kind']]);
    }

    public function test_an_older_app_accepts_without_minutes(): void
    {
        Sanctum::actingAs(User::factory()->staff()->create(), ['ops']);
        $order = Order::factory()->create(['prep_minutes' => 5, 'estimate_minutes' => 12]);

        $this->postJson("/api/v1/orders/{$order->reference}/accept")->assertOk()->assertJsonPath('data.prep_minutes', 12);
    }

    public function test_the_times_settings_are_saved_from_the_app_by_the_owner_only(): void
    {
        Sanctum::actingAs(User::factory()->staff()->create(), ['ops']);
        $this->getJson('/api/v1/settings/times')->assertForbidden();

        Sanctum::actingAs(User::factory()->owner()->create(), ['ops']);
        $this->getJson('/api/v1/settings/times')->assertOk()
            ->assertJsonPath('data.times.item_minutes', 5)
            ->assertJsonPath('data.times.minutes_per_km', 3)
            ->assertJsonPath('data.times.handover_minutes', 5);

        $this->putJson('/api/v1/settings/times', ['times' => ['item_minutes' => 6, 'minutes_per_km' => 2.5, 'handover_minutes' => 0]])->assertOk()
            ->assertJsonPath('data.times.minutes_per_km', 2.5);
        $this->assertSame(6, config('shop.times.item_minutes'));
    }

    private function deliveryOn(): void
    {
        config([
            'shop.delivery.enabled' => true,
            'shop.delivery.demo_distance' => false,
            'services.google_maps.server_key' => 'server-test-key',
            'shop.delivery.bands' => [['from' => 0, 'to' => 10, 'fee' => 1.5]],
        ]);
    }

    private function placeDelivery(): void
    {
        $this->signedIn()
            ->set('method', 'delivery')
            ->set('address', ['building' => 'B', 'street' => 'S', 'apartment' => '1', 'floor' => '1', 'directions' => '', 'km' => 0, 'lat' => null, 'lng' => null, 'estimated' => false])
            ->dispatch('pin-picked', lat: self::PIN['lat'], lng: self::PIN['lng'])
            ->call('saveAddress')
            ->set('acceptTerms', true)->call('placeOrder')
            ->assertHasNoErrors();
    }

    private function signedIn(): Testable
    {
        return Livewire::test(Checkout::class)
            ->set('name', 'Test Guest')
            ->set('phone', '0791234567')
            ->call('signIn')
            ->assertSet('step', 2);
    }
}
