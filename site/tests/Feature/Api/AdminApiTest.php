<?php

namespace Tests\Feature\Api;

use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * The admin tab of the dashboard app: product availability for the team, the sales summary for the owner.
 */
class AdminApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Accept-Language', 'ar');
    }

    public function test_products_are_listed_once_under_their_category_in_admin_order(): void
    {
        Sanctum::actingAs(User::factory()->staff()->create(), ['ops']);

        $drinks = Category::factory()->create(['name_ar' => 'مشروبات', 'sort' => 2]);
        $coffee = Category::factory()->create(['name_ar' => 'قهوة', 'sort' => 1]);
        Product::factory()->for($coffee)->create(['name_ar' => 'لاتيه', 'sort' => 2, 'stock_qty' => 3]);
        Product::factory()->for($coffee)->unavailable()->create(['name_ar' => 'إسبريسو', 'sort' => 1]);
        Product::factory()->for($drinks)->unlisted()->create(['name_ar' => 'ماء']);
        Category::factory()->create(['name_ar' => 'فاضي']);

        $this->getJson('/api/v1/products')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'قهوة')
            ->assertJsonPath('data.0.products.0.name', 'إسبريسو')
            ->assertJsonPath('data.0.products.0.available', false)
            ->assertJsonPath('data.0.products.1.name', 'لاتيه')
            ->assertJsonPath('data.0.products.1.stock_qty', 3)
            ->assertJsonPath('data.1.name', 'مشروبات')
            ->assertJsonPath('data.1.products.0.listed_on_menu', false);
    }

    public function test_the_team_turns_an_item_off_and_sets_its_stock(): void
    {
        Sanctum::actingAs(User::factory()->staff()->create(), ['ops']);
        $product = Product::factory()->create(['price' => 2.5]);

        $this->patchJson("/api/v1/products/{$product->id}", ['available' => false])
            ->assertOk()
            ->assertJsonPath('data.available', false);
        $this->assertFalse($product->fresh()->available);
        $this->assertFalse($product->fresh()->isOrderable());

        $this->patchJson("/api/v1/products/{$product->id}", ['stock_qty' => 4])->assertJsonPath('data.stock_qty', 4);
        $this->patchJson("/api/v1/products/{$product->id}", ['stock_qty' => null])->assertJsonPath('data.stock_qty', null);
        $this->assertSame(2.5, (float) $product->fresh()->price);
    }

    public function test_availability_rejects_bad_values(): void
    {
        Sanctum::actingAs(User::factory()->staff()->create(), ['ops']);
        $product = Product::factory()->create(['price' => 2.5]);

        $this->patchJson("/api/v1/products/{$product->id}", ['available' => 'maybe'])->assertUnprocessable();
        $this->patchJson("/api/v1/products/{$product->id}", ['stock_qty' => -1])->assertUnprocessable();
        $this->patchJson("/api/v1/products/{$product->id}", ['slug' => 'other', 'sort' => 9])->assertOk();

        $this->assertNotSame('other', $product->fresh()->slug);
        $this->assertTrue($product->fresh()->available);
    }

    public function test_the_list_carries_every_category_for_the_product_form(): void
    {
        Sanctum::actingAs(User::factory()->staff()->create(), ['ops']);
        Category::factory()->create(['name_ar' => 'قهوة', 'sort' => 1]);
        Category::factory()->create(['name_ar' => 'فاضي', 'sort' => 2]);

        $this->getJson('/api/v1/products')
            ->assertOk()
            ->assertJsonCount(2, 'categories')
            ->assertJsonPath('categories.1.name', 'فاضي');
    }

    public function test_the_team_adds_a_product_that_shows_in_its_menu_section(): void
    {
        Sanctum::actingAs(User::factory()->staff()->create(), ['ops']);
        $coffee = Category::factory()->create(['name_ar' => 'قهوة', 'visible' => true]);
        Product::factory()->create(['slug' => 'iced-latte']);

        $response = $this->postJson('/api/v1/products', [
            'name_ar' => 'لاتيه مثلج',
            'name_en' => 'Iced Latte',
            'description_ar' => 'إسبريسو مع حليب وثلج',
            'category_id' => $coffee->id,
            'price' => 3.25,
            'sale_price' => 2.75,
            'prep_time_min' => 5,
            'stock_qty' => 20,
        ])->assertCreated();

        $product = Product::findOrFail($response->json('data.id'));
        $this->assertSame('iced-latte-2', $product->slug);
        $this->assertTrue($product->available);
        $this->assertTrue($product->listed_on_menu);
        $this->assertSame(2.75, $product->unitPrice());
        $this->assertTrue($product->categories()->whereKey($coffee->id)->exists());
        $response->assertJsonPath('data.name', 'لاتيه مثلج')->assertJsonPath('data.has_image', false);

        $this->get('/menu')->assertSee('لاتيه مثلج');
    }

    public function test_a_new_product_needs_both_names_and_a_price_and_a_lower_sale_price(): void
    {
        Sanctum::actingAs(User::factory()->staff()->create(), ['ops']);

        $this->postJson('/api/v1/products', ['name_ar' => 'شاي'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name_en', 'price']);
        $this->postJson('/api/v1/products', ['name_ar' => 'شاي', 'name_en' => 'Tea', 'price' => 2, 'sale_price' => 2])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['sale_price']);
        $this->postJson('/api/v1/products', ['name_ar' => 'شاي', 'name_en' => 'Tea', 'price' => 2, 'category_id' => 999])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['category_id']);

        $this->assertSame(0, Product::count());
    }

    public function test_the_team_edits_a_product_and_moves_it_to_another_category(): void
    {
        Sanctum::actingAs(User::factory()->staff()->create(), ['ops']);
        $product = Product::factory()->create(['price' => 3, 'sale_price' => 2.5]);
        $tea = Category::factory()->create();

        $this->patchJson("/api/v1/products/{$product->id}", [
            'name_ar' => 'اسم جديد',
            'price' => 4,
            'sale_price' => null,
            'cost_price' => 1.2,
            'category_id' => $tea->id,
            'listed_on_menu' => false,
        ])->assertOk()->assertJsonPath('data.name', 'اسم جديد')->assertJsonPath('data.sale_price', null);

        $product->refresh();
        $this->assertSame(4.0, $product->unitPrice());
        $this->assertSame(1.2, (float) $product->cost_price);
        $this->assertFalse($product->listed_on_menu);
        $this->assertSame($tea->id, $product->category_id);
        $this->assertTrue($product->categories()->whereKey($tea->id)->exists());

        $this->patchJson("/api/v1/products/{$product->id}", ['sale_price' => 5])->assertJsonValidationErrors(['sale_price']);
        $this->patchJson("/api/v1/products/{$product->id}", ['price' => 1, 'sale_price' => 0.5])->assertOk();
    }

    public function test_the_product_photo_is_stored_with_the_web_admin_uploads(): void
    {
        Storage::fake('site_images');
        Sanctum::actingAs(User::factory()->staff()->create(), ['ops']);
        $product = Product::factory()->create();

        $this->post("/api/v1/products/{$product->id}/image", ['image' => UploadedFile::fake()->image('latte.jpg', 640, 700)], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.has_image', true);

        $path = $product->fresh()->image;
        $this->assertStringStartsWith('images/uploads/products/', $path);
        Storage::disk('site_images')->assertExists($path);

        $this->post("/api/v1/products/{$product->id}/image", ['image' => UploadedFile::fake()->create('menu.pdf', 10, 'application/pdf')], ['Accept' => 'application/json'])
            ->assertUnprocessable();
    }

    public function test_the_owner_sees_the_same_sales_numbers_as_the_web_admin(): void
    {
        Sanctum::actingAs(User::factory()->owner()->create(), ['ops']);

        $order = Order::factory()->status(OrderStatus::Completed)->create(['total' => 5.0]);
        OrderLine::factory()->for($order)->create(['name_ar' => 'لاتيه', 'qty' => 2, 'total' => 5.0]);
        Order::factory()->status(OrderStatus::Confirmed)->create(['total' => 3.0]);
        Order::factory()->status(OrderStatus::Cancelled)->create(['total' => 9.0]);
        Order::factory()->status(OrderStatus::Completed)->create(['total' => 4.0, 'created_at' => now()->subDays(3)]);
        Order::factory()->status(OrderStatus::Completed)->create(['total' => 7.0, 'created_at' => now()->subDays(40)]);

        $this->getJson('/api/v1/reports/summary')
            ->assertOk()
            ->assertJsonPath('today.orders', 2)
            ->assertJsonPath('today.sales', 8)
            ->assertJsonPath('today.average', 4)
            ->assertJsonPath('today.cancelled', 1)
            ->assertJsonPath('last_30_days.orders', 3)
            ->assertJsonPath('last_30_days.sales', 12)
            ->assertJsonCount(30, 'daily')
            ->assertJsonPath('daily.29.date', today()->toDateString())
            ->assertJsonPath('daily.29.sales', 8)
            ->assertJsonPath('top_products.0.name', 'لاتيه')
            ->assertJsonPath('top_products.0.qty', 2);
    }

    public function test_staff_cannot_see_the_sales_summary(): void
    {
        Sanctum::actingAs(User::factory()->staff()->create(), ['ops']);

        $this->getJson('/api/v1/reports/summary')->assertForbidden();
    }

    public function test_the_admin_endpoints_need_a_team_account(): void
    {
        $product = Product::factory()->create();

        $this->getJson('/api/v1/products')->assertUnauthorized();
        $this->postJson('/api/v1/products', ['name_ar' => 'x', 'name_en' => 'x', 'price' => 1])->assertUnauthorized();
        $this->patchJson("/api/v1/products/{$product->id}", ['available' => false])->assertUnauthorized();
        $this->getJson('/api/v1/reports/summary')->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create(['role' => null]), ['ops']);
        $this->getJson('/api/v1/products')->assertForbidden();
        $this->assertTrue($product->fresh()->available);
    }
}
