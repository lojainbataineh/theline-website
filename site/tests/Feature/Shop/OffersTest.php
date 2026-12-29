<?php

namespace Tests\Feature\Shop;

use App\Livewire\Checkout;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Shop\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

/** FEATURE-REVIEW item 11: an offer price with optional dates, struck through everywhere, with its own menu section. */
class OffersTest extends TestCase
{
    use RefreshDatabase;

    private function product(array $attributes = []): Product
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id, 'price' => 3.0, 'name_ar' => 'سبانش لاتيه', ...$attributes]);
        $product->categories()->attach($category->id, ['sort' => 1]);

        return $product;
    }

    public function test_a_sale_price_without_dates_always_applies_and_shows_struck_through(): void
    {
        $product = $this->product(['sale_price' => 1.0]);

        $this->assertTrue($product->onOffer());
        $this->assertSame(1.0, $product->unitPrice());

        $this->get('/menu')->assertOk()
            ->assertSee('id="cat-offers"', false)
            ->assertSee(__('shop.offers'))
            ->assertSee('<s class="was">3.00 د.أ</s>', false)
            ->assertSee(__('shop.offer_badge'));
    }

    public function test_an_offer_runs_only_inside_its_dates(): void
    {
        $soon = $this->product(['sale_price' => 1.0, 'sale_starts_at' => now()->addDay()]);
        $over = $this->product(['sale_price' => 1.0, 'sale_ends_at' => now()->subMinute()]);
        $now = $this->product(['sale_price' => 2.0, 'sale_starts_at' => now()->subDay(), 'sale_ends_at' => now()->addDay()]);

        $this->assertFalse($soon->onOffer());
        $this->assertSame(3.0, $soon->unitPrice());
        $this->assertFalse($over->onOffer());
        $this->assertTrue($now->onOffer());
        $this->assertSame(2.0, $now->unitPrice());

        $this->travel(2)->days();
        $this->assertFalse($now->fresh()->onOffer());
        $this->assertTrue($soon->fresh()->onOffer());
    }

    public function test_without_a_running_offer_the_section_disappears(): void
    {
        $this->product(['sale_price' => 1.0, 'sale_starts_at' => now()->addWeek()]);

        $this->get('/menu')->assertOk()->assertDontSee('id="cat-offers"', false);
    }

    public function test_the_order_line_keeps_the_original_and_the_paid_price(): void
    {
        $product = $this->product(['sale_price' => 1.0]);
        app(Cart::class)->add($product->id, 2);

        Livewire::test(Checkout::class)
            ->set('name', 'Test Guest')->set('phone', '0791234567')->call('signIn')
            ->set('acceptTerms', true)->call('placeOrder')->assertHasNoErrors();

        $line = Order::first()->lines->first();
        $this->assertSame(['1.00', '3.00', '2.00'], [$line->unit_price, $line->list_price, $line->total]);
        $this->assertSame('2.00', Order::first()->total);
    }

    public function test_the_api_keeps_the_offer_dates_in_order(): void
    {
        $product = $this->product();
        Sanctum::actingAs(User::factory()->owner()->create());

        $this->patchJson("/api/v1/products/{$product->id}", ['sale_price' => 1.5, 'sale_starts_at' => '2027-01-02 10:00', 'sale_ends_at' => '2027-01-01 10:00'])
            ->assertUnprocessable()->assertJsonValidationErrors('sale_ends_at');

        $this->patchJson("/api/v1/products/{$product->id}", ['sale_price' => 1.5])
            ->assertOk()->assertJsonPath('data.on_offer', true)->assertJsonPath('data.sale_starts_at', null);
    }
}
