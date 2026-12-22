<?php

namespace Tests\Feature\Shop;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_the_seeded_catalogue_matches_menu_json(): void
    {
        $menu = json_decode(file_get_contents(config('shop.menu_json')), true);

        $this->assertSame(count($menu['categories']), Category::count());
        $this->assertSame(count($menu['products']), Product::count());

        foreach ($menu['products'] as $item) {
            $product = Product::find($item['id']);
            $this->assertNotNull($product, "Product {$item['id']} is missing");
            $this->assertEquals($item['price'], $product->price, "Price of product {$item['id']}");
        }
    }

    public function test_the_menu_lists_visible_categories_in_platform_order(): void
    {
        $response = $this->get('/menu')->assertOk();

        $visible = Category::onMenu()->pluck('id')->map(fn (int $id): string => 'data-sec="'.$id.'"')->all();

        $this->assertNotEmpty($visible);
        $response->assertSeeInOrder($visible, false);
        // Hidden on the platform: 10 Croissant and 129 offers
        $response->assertDontSee('data-sec="10"', false);
        $response->assertDontSee('data-sec="129"', false);
        $response->assertSee('بلاك آي');
        $response->assertSee('اراقيل');
    }

    public function test_disabled_items_are_hidden_and_cannot_be_added(): void
    {
        $response = $this->get('/menu')->assertOk();

        foreach ([88, 89] as $id) {
            $this->assertFalse(Product::find($id)->isOrderable());
            $response->assertDontSee('data-id="'.$id.'"', false);
            $this->postJson('/cart/lines', ['product_id' => $id])->assertUnprocessable()->assertJsonValidationErrors('product_id');
        }
    }

    public function test_an_unavailable_listed_item_is_grouped_and_cannot_be_added(): void
    {
        $product = Product::where('listed_on_menu', true)->whereNotNull('category_id')->first();
        $product->update(['available' => false]);

        $this->get('/menu')->assertOk()->assertSee('data-na="'.$product->category_id.'"', false);
        $this->postJson('/cart/lines', ['product_id' => $product->id])->assertUnprocessable();
    }

    public function test_the_latte_without_a_category_is_off_the_menu_but_orderable_from_its_old_link(): void
    {
        $latte = Product::find(1);

        $this->assertNull($latte->category_id);
        $this->get('/menu')->assertOk()->assertDontSee('data-open="1"', false);

        $this->get('/product/'.$latte->slug)->assertRedirect('/menu?item=1');
        $this->postJson('/cart/lines', ['product_id' => 1])->assertCreated();
    }

    public function test_the_menu_switches_to_english(): void
    {
        $this->get('/locale/en?redirect=/menu')->assertRedirect('/menu');

        $this->get('/menu')
            ->assertOk()
            ->assertSee('<html lang="en" dir="ltr"', false)
            ->assertSee('Product list')
            ->assertSee(' JOD');
    }
}
