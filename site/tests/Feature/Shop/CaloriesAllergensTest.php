<?php

namespace Tests\Feature\Shop;

use App\Filament\Resources\Products\Pages\EditProduct;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Shop\Catalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Calories and allergens (protocol Step 10, item 33): both optional; the item sheet gets each only when it is filled
 * in, from the fixed list; the web admin, the API and the app set them.
 */
class CaloriesAllergensTest extends TestCase
{
    use RefreshDatabase;

    private function scriptProduct(Product $product): array
    {
        return collect(app(Catalog::class)->forScript()['products'])->firstWhere('id', $product->id);
    }

    public function test_the_item_sheet_gets_calories_and_allergens_only_when_filled_in(): void
    {
        $category = Category::factory()->create();
        $filled = Product::factory()->for($category)->create(['calories' => 180, 'allergens' => ['nuts', 'milk']]);
        $plain = Product::factory()->for($category)->create();

        $this->assertSame(180, $this->scriptProduct($filled)['kcal']);
        // In the list's order, translated
        $this->assertSame(['حليب', 'مكسرات'], $this->scriptProduct($filled)['allergens']);
        $this->assertNull($this->scriptProduct($plain)['kcal']);
        $this->assertSame([], $this->scriptProduct($plain)['allergens']);

        app()->setLocale('en');
        $this->assertSame(['Milk', 'Tree nuts'], $this->scriptProduct($filled)['allergens']);
    }

    public function test_the_api_saves_them_from_the_fixed_list_only(): void
    {
        Sanctum::actingAs(User::factory()->owner()->create(), ['ops']);
        $product = Product::factory()->create();

        // An older app build sends only the older fields: the new ones come back empty and prep_time_min stays
        $this->patchJson("/api/v1/products/{$product->id}", ['available' => true])->assertOk()
            ->assertJsonPath('data.calories', null)
            ->assertJsonPath('data.allergens', [])
            ->assertJsonPath('data.prep_time_min', $product->prep_time_min);

        $this->patchJson("/api/v1/products/{$product->id}", ['calories' => 95, 'allergens' => ['gluten', 'milk']])->assertOk()
            ->assertJsonPath('data.calories', 95)
            ->assertJsonPath('data.allergens', ['milk', 'gluten']);

        $this->patchJson("/api/v1/products/{$product->id}", ['allergens' => ['chocolate']])->assertUnprocessable();

        $this->patchJson("/api/v1/products/{$product->id}", ['calories' => null, 'allergens' => []])->assertOk()
            ->assertJsonPath('data.calories', null)
            ->assertJsonPath('data.allergens', []);
        $this->assertNull($product->fresh()->allergens);
    }

    public function test_the_web_admin_form_saves_them(): void
    {
        $this->actingAs(User::factory()->owner()->create());
        $product = Product::factory()->create();

        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm(['calories' => 120, 'allergens' => ['soy', 'eggs']])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame([120, ['eggs', 'soy']], [$product->fresh()->calories, $product->fresh()->allergens]);
    }
}
