<?php

namespace Tests\Feature\Api;

use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\OptionGroup;
use App\Models\OptionValue;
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
 * The admin tab of the dashboard app (owner only, like the web admin): products, availability and the sales summary.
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
        Sanctum::actingAs(User::factory()->owner()->create(), ['ops']);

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
        Sanctum::actingAs(User::factory()->owner()->create(), ['ops']);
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
        Sanctum::actingAs(User::factory()->owner()->create(), ['ops']);
        $product = Product::factory()->create(['price' => 2.5]);

        $this->patchJson("/api/v1/products/{$product->id}", ['available' => 'maybe'])->assertUnprocessable();
        $this->patchJson("/api/v1/products/{$product->id}", ['stock_qty' => -1])->assertUnprocessable();
        $this->patchJson("/api/v1/products/{$product->id}", ['slug' => 'other', 'sort' => 9])->assertOk();

        $this->assertNotSame('other', $product->fresh()->slug);
        $this->assertTrue($product->fresh()->available);
    }

    public function test_the_list_carries_every_category_for_the_product_form(): void
    {
        Sanctum::actingAs(User::factory()->owner()->create(), ['ops']);
        Category::factory()->create(['name_ar' => 'قهوة', 'sort' => 1]);
        Category::factory()->create(['name_ar' => 'فاضي', 'sort' => 2]);

        $this->getJson('/api/v1/products')
            ->assertOk()
            ->assertJsonCount(2, 'categories')
            ->assertJsonPath('categories.1.name', 'فاضي');
    }

    public function test_the_team_adds_a_product_that_shows_in_its_menu_section(): void
    {
        Sanctum::actingAs(User::factory()->owner()->create(), ['ops']);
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
        Sanctum::actingAs(User::factory()->owner()->create(), ['ops']);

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
        Sanctum::actingAs(User::factory()->owner()->create(), ['ops']);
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
        Sanctum::actingAs(User::factory()->owner()->create(), ['ops']);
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

    public function test_the_team_changes_the_sugar_options_of_turkish_coffee(): void
    {
        Sanctum::actingAs(User::factory()->owner()->create(), ['ops']);
        $coffee = Product::factory()->create(['name_ar' => 'قهوة تركية']);
        $sugar = OptionGroup::factory()->for($coffee)->required()->create(['name_ar' => 'السكر', 'name_en' => 'Sugar']);
        $plain = OptionValue::factory()->for($sugar, 'group')->create(['name_ar' => 'سادة', 'name_en' => 'Plain', 'sort' => 0]);
        $medium = OptionValue::factory()->for($sugar, 'group')->create(['name_ar' => 'وسط', 'name_en' => 'Medium', 'sort' => 1]);
        $sweet = OptionValue::factory()->for($sugar, 'group')->create(['name_ar' => 'حلوة', 'name_en' => 'Sweet', 'sort' => 2]);
        $line = OrderLine::factory()->create(['product_id' => $coffee->id, 'options' => [['group' => 'السكر', 'value' => 'حلوة']]]);

        $this->putJson("/api/v1/products/{$coffee->id}/options", ['groups' => [
            [
                'id' => $sugar->id, 'name_ar' => 'درجة السكر', 'name_en' => 'Sugar level', 'type' => 'radio', 'required' => true,
                'values' => [
                    ['id' => $medium->id, 'name_ar' => 'وسط', 'name_en' => 'Medium', 'price' => 0],
                    ['id' => $plain->id, 'name_ar' => 'سادة', 'name_en' => 'Plain', 'price' => 0],
                    ['name_ar' => 'على الريحة', 'name_en' => 'Light', 'price' => 0],
                ],
            ],
            [
                'name_ar' => 'إضافات', 'name_en' => 'Extras', 'type' => 'checkbox',
                'values' => [['name_ar' => 'هيل زيادة', 'name_en' => 'Extra cardamom', 'price' => 0.25]],
            ],
        ]])
            ->assertOk()
            ->assertJsonPath('data.option_groups.0.id', $sugar->id)
            ->assertJsonPath('data.option_groups.0.name_ar', 'درجة السكر')
            ->assertJsonPath('data.option_groups.0.values.0.id', $medium->id)
            ->assertJsonPath('data.option_groups.0.values.1.id', $plain->id)
            ->assertJsonPath('data.option_groups.0.values.2.name_ar', 'على الريحة')
            ->assertJsonPath('data.option_groups.1.type', 'checkbox')
            ->assertJsonPath('data.option_groups.1.required', false)
            ->assertJsonPath('data.option_groups.1.values.0.price', 0.25);

        $this->assertModelMissing($sweet);
        $this->assertSame(['وسط', 'سادة', 'على الريحة'], $sugar->values()->pluck('name_ar')->all());
        $this->assertSame([['group' => 'السكر', 'value' => 'حلوة']], $line->fresh()->options);

        $this->getJson('/api/v1/products')->assertJsonPath('data.0.products.0.option_groups.0.name_ar', 'درجة السكر');

        $this->putJson("/api/v1/products/{$coffee->id}/options", ['groups' => []])->assertOk()->assertJsonCount(0, 'data.option_groups');
        $this->assertSame(0, OptionGroup::count());
        $this->assertSame(0, OptionValue::count());
    }

    public function test_options_follow_the_web_admin_rules_and_stay_on_their_own_product(): void
    {
        Sanctum::actingAs(User::factory()->owner()->create(), ['ops']);
        $coffee = Product::factory()->create();
        $tea = Product::factory()->create();
        $teaGroup = OptionGroup::factory()->for($tea)->create();
        $teaValue = OptionValue::factory()->for($teaGroup, 'group')->create();

        $this->putJson("/api/v1/products/{$coffee->id}/options", ['groups' => [
            ['name_ar' => 'السكر', 'name_en' => 'Sugar', 'type' => 'dropdown', 'values' => []],
        ]])->assertUnprocessable()->assertJsonValidationErrors(['groups.0.type', 'groups.0.values']);
        $this->putJson("/api/v1/products/{$coffee->id}/options", ['groups' => [
            ['name_ar' => 'السكر', 'name_en' => '', 'type' => 'radio', 'values' => [['name_ar' => 'وسط', 'name_en' => 'Medium', 'price' => -1]]],
        ]])->assertUnprocessable()->assertJsonValidationErrors(['groups.0.name_en', 'groups.0.values.0.price']);
        $this->putJson("/api/v1/products/{$coffee->id}/options", [])->assertUnprocessable();

        $this->putJson("/api/v1/products/{$coffee->id}/options", ['groups' => [
            ['id' => $teaGroup->id, 'name_ar' => 'السكر', 'name_en' => 'Sugar', 'type' => 'select', 'values' => [
                ['id' => $teaValue->id, 'name_ar' => 'وسط', 'name_en' => 'Medium', 'price' => 0],
            ]],
        ]])->assertOk();

        $this->assertSame($tea->id, $teaGroup->fresh()->product_id);
        $this->assertSame($teaGroup->id, $teaValue->fresh()->option_group_id);
        $this->assertSame(1, $coffee->optionGroups()->count());
        $this->assertNotSame($teaGroup->id, $coffee->optionGroups()->value('id'));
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
        $this->putJson('/api/v1/products/1/options', ['groups' => []])->assertUnauthorized();
        $this->patchJson("/api/v1/products/{$product->id}", ['available' => false])->assertUnauthorized();
        $this->getJson('/api/v1/reports/summary')->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create(['role' => null]), ['ops']);
        $this->getJson('/api/v1/products')->assertForbidden();
        $this->assertTrue($product->fresh()->available);
    }
}
