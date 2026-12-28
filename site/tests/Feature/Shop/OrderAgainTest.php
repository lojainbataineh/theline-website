<?php

namespace Tests\Feature\Shop;

use App\Enums\OrderStatus;
use App\Livewire\OrderTracker;
use App\Models\OptionGroup;
use App\Models\OptionValue;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\Product;
use App\Shop\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** FEATURE-REVIEW item 10: "order again" fills the cart from an ended order at today's prices, and never orders. */
class OrderAgainTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_ended_order_goes_back_in_the_cart_at_todays_prices(): void
    {
        $latte = Product::factory()->create(['price' => 3.0]);
        $milk = OptionGroup::factory()->for($latte)->required()->create(['name_ar' => 'الحليب']);
        $oat = OptionValue::factory()->for($milk, 'group')->create(['name_ar' => 'شوفان', 'price' => 0.5]);
        $mocha = Product::factory()->create(['price' => 2.5]);
        $gone = Product::factory()->create(['available' => false]);

        $order = Order::factory()->status(OrderStatus::Completed)->create();
        // An older line, saved before option ids were kept: matched by name
        OrderLine::factory()->for($order)->create(['product_id' => $latte->id, 'name_ar' => $latte->name_ar, 'unit_price' => 3.5, 'qty' => 2, 'note' => 'Hot',
            'options' => [['group_ar' => 'الحليب', 'name_ar' => 'شوفان', 'name_en' => 'Oat', 'price' => 0.5]]]);
        // The price went up since
        OrderLine::factory()->for($order)->create(['product_id' => $mocha->id, 'name_ar' => $mocha->name_ar, 'unit_price' => 2.0]);
        OrderLine::factory()->for($order)->create(['product_id' => $gone->id, 'name_ar' => $gone->name_ar]);

        session(['customer_id' => $order->customer_id]);
        Livewire::test(OrderTracker::class, ['order' => $order])
            ->assertSee(__('orders.again.button'))
            ->call('orderAgain')
            ->assertRedirect(route('checkout'));

        $cart = app(Cart::class);
        $this->assertSame(3, $cart->count());
        $this->assertEquals(9.5, $cart->subtotal()); // 2 × (3.00 + 0.50) + 2.50
        $line = $cart->lines()->firstWhere('product.id', $latte->id);
        $this->assertSame([$oat->id], $line->values->pluck('id')->all());
        $this->assertSame('Hot', $line->note);

        $this->assertSame(['added' => 2, 'missing' => [$gone->name_ar], 'changed' => [$mocha->name_ar]], session('order_again'));
        $this->assertSame(1, Order::count()); // nothing was ordered
    }

    public function test_an_open_order_has_no_order_again(): void
    {
        $order = Order::factory()->create();
        session(['customer_id' => $order->customer_id]);

        Livewire::test(OrderTracker::class, ['order' => $order])
            ->assertDontSee(__('orders.again.button'))
            ->call('orderAgain')
            ->assertNoRedirect();
    }
}
