<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * The admin tab by category (docs/API.md, "Admin tab: products and sales summary"): the categories with their
 * counts, one category's products a page at a time, and the switch answering with fresh counts.
 */
class ProductCategoriesApiTest extends TestCase
{
    use RefreshDatabase;

    private Category $coffee;

    private Category $frappe;

    private Category $offers;

    private Product $cheesecake;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Accept-Language', 'ar');

        $this->frappe = Category::factory()->create(['name_ar' => 'فرابيه', 'name_en' => 'Frappe', 'sort' => 2, 'image' => 'images/frappe.jpg']);
        $this->coffee = Category::factory()->create(['name_ar' => 'قهوة', 'name_en' => 'Coffee', 'sort' => 1]);
        $this->offers = Category::factory()->create(['name_ar' => 'العروض', 'name_en' => 'offers', 'sort' => null, 'visible' => false]);

        Product::factory()->for($this->coffee)->create(['name_ar' => 'إسبريسو', 'name_en' => 'Espresso', 'sort' => 1]);
        Product::factory()->for($this->coffee)->unavailable()->create(['name_ar' => 'لاتيه بارد', 'name_en' => 'Iced latte', 'sort' => 2]);
        Product::factory()->for($this->coffee)->unlisted()->create(['name_ar' => 'قهوة تركية', 'name_en' => 'Turkish coffee', 'sort' => 3]);
        Product::factory()->for($this->frappe)->create(['name_ar' => 'فرابيه كراميل', 'name_en' => 'Caramel frappe', 'sort' => 1]);

        // Like #87: in Frappe as its section, and linked to the hidden "offers" too.
        $this->cheesecake = Product::factory()->for($this->frappe)->create(['name_ar' => 'فرابيه تشيزكيك', 'name_en' => 'Cheesecake frappe', 'sort' => 2]);
        $this->cheesecake->categories()->attach([$this->frappe->id => ['sort' => 2], $this->offers->id => ['sort' => 1]]);

        // Like #1 Latte: in no category, still orderable from its old link.
        Product::factory()->unlisted()->create(['category_id' => null, 'name_ar' => 'لاتيه', 'name_en' => 'Latte']);
    }

    private function asOwner(): void
    {
        Sanctum::actingAs(User::factory()->owner()->create(), ['ops']);
    }

    private function asStaff(): void
    {
        Sanctum::actingAs(User::factory()->staff()->create(), ['ops']);
    }

    public function test_the_owner_gets_every_category_in_menu_order_with_counts(): void
    {
        $this->asOwner();

        $response = $this->getJson('/api/v1/products/categories')->assertOk();

        $this->assertSame([$this->coffee->id, $this->frappe->id, $this->offers->id, null], array_column($response->json('data'), 'id'));
        $response
            ->assertJsonPath('data.0.name', 'قهوة')
            ->assertJsonPath('data.0.name_en', 'Coffee')
            ->assertJsonPath('data.0.products_count', 3)
            ->assertJsonPath('data.0.available_count', 2)
            ->assertJsonPath('data.0.hidden_count', 1)
            ->assertJsonPath('data.0.image_url', null)
            ->assertJsonPath('data.1.image_url', asset('images/frappe.jpg'))
            ->assertJsonPath('data.1.products_count', 2)
            ->assertJsonPath('data.2.visible', false)
            ->assertJsonPath('data.2.products_count', 1)
            ->assertJsonPath('data.3.name', 'منتجات أخرى')
            ->assertJsonPath('data.3.products_count', 1)
            ->assertJsonPath('data.3.hidden_count', 1)
            ->assertJsonCount(3, 'categories');
    }

    public function test_category_names_follow_the_language(): void
    {
        $this->asOwner();

        $response = $this->withHeader('Accept-Language', 'en')->getJson('/api/v1/products/categories')->assertOk();

        $response->assertJsonPath('data.0.name', 'Coffee')->assertJsonPath('data.3.name', 'Other products');
    }

    public function test_a_category_lists_its_products_a_page_at_a_time(): void
    {
        $this->asOwner();

        $first = $this->getJson("/api/v1/products?category={$this->coffee->id}&per_page=2")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'إسبريسو')
            ->assertJsonPath('data.1.available', false)
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.last_page', 2);
        $this->assertArrayHasKey('option_groups', $first->json('data.0'));

        $this->getJson("/api/v1/products?category={$this->coffee->id}&per_page=2&page=2")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'قهوة تركية')
            ->assertJsonPath('data.0.listed_on_menu', false);

        $this->getJson('/api/v1/products?category=other')->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'لاتيه');
        $this->getJson('/api/v1/products?category=999')->assertJsonValidationErrors(['category']);
        $this->getJson('/api/v1/products?category=x')->assertJsonValidationErrors(['category']);
        $this->getJson('/api/v1/products?per_page=500')->assertJsonValidationErrors(['per_page']);
    }

    public function test_a_product_in_two_categories_is_listed_in_each(): void
    {
        $this->asOwner();

        $this->getJson("/api/v1/products?category={$this->frappe->id}")
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.1.id', $this->cheesecake->id)
            ->assertJsonPath('data.1.category_ids', [$this->frappe->id, $this->offers->id]);

        $this->getJson("/api/v1/products?category={$this->offers->id}")
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->cheesecake->id);
    }

    public function test_search_works_inside_a_category_and_across_all(): void
    {
        $this->asOwner();

        $this->getJson('/api/v1/products?'.http_build_query(['category' => $this->frappe->id, 'search' => 'تشيز']))
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->cheesecake->id);

        $everywhere = $this->getJson('/api/v1/products?search=latte')->assertOk();
        $found = collect($everywhere->json('data'))->pluck('category_ids', 'name');
        $this->assertEqualsCanonicalizing(['لاتيه بارد', 'لاتيه'], $found->keys()->all());
        $this->assertSame([$this->coffee->id], $found['لاتيه بارد']);
        $this->assertSame([], $found['لاتيه']);

        $this->getJson('/api/v1/products?search=%25')->assertJsonCount(0, 'data');
    }

    public function test_the_list_without_filters_is_unchanged(): void
    {
        $this->asOwner();

        $response = $this->getJson('/api/v1/products')->assertOk()->assertJsonCount(3, 'data')->assertJsonCount(3, 'categories');

        $this->assertSame([$this->coffee->id, $this->frappe->id, null], array_column($response->json('data'), 'id'));
        $this->assertArrayNotHasKey('category_ids', $response->json('data.1.products.1'));
        $this->assertArrayNotHasKey('meta', $response->json());
    }

    public function test_the_switch_answers_with_the_product_and_fresh_counts(): void
    {
        $this->asOwner();

        $this->patchJson("/api/v1/products/{$this->cheesecake->id}", ['available' => false])
            ->assertOk()
            ->assertJsonPath('data.available', false)
            ->assertJsonPath('data.category_ids', [$this->frappe->id, $this->offers->id])
            ->assertJsonPath('category_counts', [
                ['id' => $this->frappe->id, 'products_count' => 2, 'available_count' => 1, 'hidden_count' => 0],
                ['id' => $this->offers->id, 'products_count' => 1, 'available_count' => 0, 'hidden_count' => 0],
            ]);

        $this->assertFalse($this->cheesecake->fresh()->available);
    }

    public function test_moving_a_product_counts_the_old_and_new_category(): void
    {
        $this->asOwner();
        $latte = Product::query()->where('name_en', 'Latte')->firstOrFail();

        $counts = $this->patchJson("/api/v1/products/{$latte->id}", ['category_id' => $this->coffee->id])
            ->assertOk()
            ->json('category_counts');

        $this->assertSame([$this->coffee->id, null], array_column($counts, 'id'));
        $this->assertSame(4, $counts[0]['products_count']);
        $this->assertSame(0, $counts[1]['products_count']);
    }

    public function test_access_stays_as_it_was(): void
    {
        $this->getJson('/api/v1/products/categories')->assertUnauthorized();
        $this->getJson("/api/v1/products?category={$this->coffee->id}")->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create(), ['ops']);
        $this->getJson('/api/v1/products/categories')->assertForbidden();
        $this->getJson("/api/v1/products?category={$this->coffee->id}")->assertForbidden();

        // Staff are refused on the whole menu, as in the web admin (ProductPolicy and CategoryPolicy are owner only).
        $this->asStaff();
        $this->getJson('/api/v1/products/categories')->assertForbidden();
        $this->getJson("/api/v1/products?category={$this->coffee->id}")->assertForbidden();
        $this->getJson('/api/v1/categories')->assertForbidden();
        $this->putJson("/api/v1/categories/{$this->coffee->id}/visibility", ['visible' => false])->assertForbidden();
        $this->assertTrue($this->coffee->fresh()->visible);
    }
}
