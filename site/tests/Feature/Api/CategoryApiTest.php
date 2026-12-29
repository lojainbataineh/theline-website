<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Shop\Catalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Categories in the dashboard app (docs/API.md, "Categories (owner)"): owner only, with the web admin's rules.
 */
class CategoryApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Accept-Language', 'ar');
    }

    private function asOwner(): User
    {
        Sanctum::actingAs($owner = User::factory()->owner()->create(), ['ops']);

        return $owner;
    }

    public function test_the_owner_lists_categories_in_menu_order_with_their_product_counts(): void
    {
        $this->asOwner();
        $unordered = Category::factory()->create(['sort' => null, 'visible' => false]);
        $second = Category::factory()->create(['name_ar' => 'حلويات', 'sort' => 2, 'visible' => false]);
        $first = Category::factory()->create(['name_ar' => 'قهوة', 'name_en' => 'Coffee', 'sort' => 1, 'image_tab' => 'images/tab.png']);
        Product::factory()->count(3)->for($first)->create();

        $this->getJson('/api/v1/categories')
            ->assertOk()
            ->assertJsonPath('data.0.id', $first->id)
            ->assertJsonPath('data.0.name', 'قهوة')
            ->assertJsonPath('data.0.name_en', 'Coffee')
            ->assertJsonPath('data.0.products_count', 3)
            ->assertJsonPath('data.0.can_delete', false)
            ->assertJsonPath('data.0.image_tab_url', asset('images/tab.png'))
            ->assertJsonPath('data.1.id', $second->id)
            ->assertJsonPath('data.1.visible', false)
            ->assertJsonPath('data.1.can_delete', true)
            ->assertJsonPath('data.2.id', $unordered->id)
            ->assertJsonPath('next_sort', 3);
    }

    public function test_the_owner_adds_a_category_that_goes_last_and_shows_in_the_web_admin(): void
    {
        $owner = $this->asOwner();
        Category::factory()->create(['sort' => 7]);

        $this->postJson('/api/v1/categories', ['name_ar' => 'شاي', 'name_en' => 'Tea', 'slug' => 'tea'])
            ->assertCreated()
            ->assertJsonPath('data.name_ar', 'شاي')
            ->assertJsonPath('data.sort', 8)
            ->assertJsonPath('data.visible', true)
            ->assertJsonPath('data.products_count', 0);

        $this->assertSame(8, Category::where('slug', 'tea')->value('sort'));
        $this->actingAs($owner, 'web')->get('/admin/categories')->assertOk()->assertSee('شاي');
    }

    public function test_the_web_admin_rules_apply_to_new_categories(): void
    {
        $this->asOwner();
        Category::factory()->create(['name_ar' => 'قهوة', 'name_en' => 'Coffee', 'slug' => 'coffee']);

        $this->postJson('/api/v1/categories', ['name_ar' => 'قهوة', 'name_en' => 'coffee', 'slug' => 'coffee'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.name_ar.0', 'يوجد تصنيف اسمه بالعربية «قهوة». اختر اسماً آخر.')
            ->assertJsonPath('errors.name_en.0', 'يوجد تصنيف اسمه بالإنجليزية «coffee». اختر اسماً آخر.')
            ->assertJsonValidationErrors(['slug']);

        $this->postJson('/api/v1/categories', ['name_ar' => 'جديد', 'name_en' => 'New', 'slug' => 'not a slug', 'sort' => 70000])
            ->assertJsonValidationErrors(['slug', 'sort']);

        $this->postJson('/api/v1/categories', [])->assertJsonValidationErrors(['name_ar', 'name_en', 'slug']);
        $this->assertSame(1, Category::count());
    }

    public function test_the_owner_edits_a_category_and_keeps_its_own_names(): void
    {
        $this->asOwner();
        $category = Category::factory()->create(['name_ar' => 'قهوة', 'name_en' => 'Coffee', 'slug' => 'coffee']);
        Category::factory()->create(['name_ar' => 'شاي', 'name_en' => 'Tea', 'slug' => 'tea']);

        $this->patchJson("/api/v1/categories/{$category->id}", ['name_ar' => 'قهوة', 'name_en' => 'Coffee', 'home_sort' => 4, 'sort' => 9])
            ->assertOk()
            ->assertJsonPath('data.home_sort', 4)
            ->assertJsonPath('data.sort', 9);

        $this->patchJson("/api/v1/categories/{$category->id}", ['name_ar' => 'شاي'])
            ->assertJsonPath('errors.name_ar.0', 'يوجد تصنيف اسمه بالعربية «شاي». اختر اسماً آخر.');

        $this->assertSame('قهوة', $category->fresh()->name_ar);
    }

    public function test_hiding_a_category_takes_it_off_the_menu_at_once(): void
    {
        $this->asOwner();
        $category = Category::factory()->create(['name_ar' => 'قهوة']);
        Product::factory()->for($category)->create(['name_ar' => 'لاتيه']);
        $this->assertContains($category->id, (new Catalog)->sections()->pluck('id'));

        $this->putJson("/api/v1/categories/{$category->id}/visibility", ['visible' => false])
            ->assertOk()
            ->assertJsonPath('data.visible', false);

        $this->assertNotContains($category->id, (new Catalog)->sections()->pluck('id'));
        $this->putJson("/api/v1/categories/{$category->id}/visibility", [])->assertJsonValidationErrors(['visible']);
    }

    public function test_a_new_category_reaches_the_menu_once_it_has_an_available_product(): void
    {
        $this->asOwner();

        $id = $this->postJson('/api/v1/categories', ['name_ar' => 'شاي', 'name_en' => 'Tea', 'slug' => 'tea'])->json('data.id');
        $this->assertNotContains($id, (new Catalog)->sections()->pluck('id'));

        $this->postJson('/api/v1/products', ['name_ar' => 'شاي بالنعنع', 'name_en' => 'Mint tea', 'price' => 1.5, 'category_id' => $id])->assertCreated();

        $this->assertSame($id, (new Catalog)->sections()->last()->id);
        $this->get('/menu')->assertOk()->assertSee('شاي بالنعنع');
    }

    public function test_the_owner_uploads_the_image_and_the_tab_icon(): void
    {
        Storage::fake('site_images');
        $this->asOwner();
        $category = Category::factory()->create();

        $image = $this->post("/api/v1/categories/{$category->id}/image", ['slot' => 'image', 'image' => UploadedFile::fake()->image('section.jpg', 640, 400)], ['Accept' => 'application/json'])
            ->assertOk()
            ->json('data.image_url');
        $this->post("/api/v1/categories/{$category->id}/image", ['slot' => 'image_tab', 'image' => UploadedFile::fake()->image('tab.png', 160, 160)], ['Accept' => 'application/json'])
            ->assertOk();

        $category->refresh();
        $this->assertStringStartsWith('images/uploads/categories/', $category->image);
        $this->assertSame(asset($category->image), $image);
        Storage::disk('site_images')->assertExists([$category->image, $category->image_tab]);

        $this->post("/api/v1/categories/{$category->id}/image", ['slot' => 'cover', 'image' => UploadedFile::fake()->image('x.jpg')], ['Accept' => 'application/json'])
            ->assertJsonValidationErrors(['slot']);
        $this->post("/api/v1/categories/{$category->id}/image", ['slot' => 'image', 'image' => UploadedFile::fake()->create('menu.pdf', 10, 'application/pdf')], ['Accept' => 'application/json'])
            ->assertJsonValidationErrors(['image']);
        $this->post("/api/v1/categories/{$category->id}/image", ['slot' => 'image_tab', 'image' => UploadedFile::fake()->image('big.png')->size(3000)], ['Accept' => 'application/json'])
            ->assertJsonValidationErrors(['image']);
    }

    public function test_only_an_empty_category_can_be_deleted_with_a_clear_reason(): void
    {
        $this->asOwner();
        $full = Category::factory()->create();
        Product::factory()->for($full)->create();
        $linked = Category::factory()->create();
        $linked->products()->attach(Product::factory()->create(), ['sort' => 1]);
        $empty = Category::factory()->create();

        $this->deleteJson("/api/v1/categories/{$full->id}")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'لا يمكن حذف تصنيف يحتوي على منتجات. انقل منتجاته أو أخفِه.');
        $this->deleteJson("/api/v1/categories/{$linked->id}")->assertUnprocessable();
        $this->deleteJson("/api/v1/categories/{$empty->id}")->assertNoContent();

        $this->assertModelExists($full);
        $this->assertModelExists($linked);
        $this->assertModelMissing($empty);
    }

    public function test_staff_get_403_from_every_category_endpoint(): void
    {
        Storage::fake('site_images');
        Sanctum::actingAs(User::factory()->staff()->create(), ['ops']);
        $category = Category::factory()->create(['name_ar' => 'قهوة']);

        $this->getJson('/api/v1/categories')->assertForbidden()->assertJsonPath('message', 'هذه الميزة للمالك فقط.');
        $this->postJson('/api/v1/categories', ['name_ar' => 'شاي', 'name_en' => 'Tea', 'slug' => 'tea'])->assertForbidden();
        $this->patchJson("/api/v1/categories/{$category->id}", ['name_ar' => 'تغيير'])->assertForbidden();
        $this->putJson("/api/v1/categories/{$category->id}/visibility", ['visible' => false])->assertForbidden();
        $this->post("/api/v1/categories/{$category->id}/image", ['slot' => 'image', 'image' => UploadedFile::fake()->image('x.jpg')], ['Accept' => 'application/json'])->assertForbidden();
        $this->deleteJson("/api/v1/categories/{$category->id}")->assertForbidden();

        $this->assertSame(1, Category::count());
        $this->assertSame('قهوة', $category->fresh()->name_ar);
        $this->assertTrue($category->fresh()->visible);
    }

    public function test_guests_and_customers_are_refused(): void
    {
        $this->getJson('/api/v1/categories')->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create(), ['ops']);
        $this->getJson('/api/v1/categories')->assertForbidden();
    }
}
