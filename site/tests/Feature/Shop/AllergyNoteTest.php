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
 * The optional allergy note (Arabic and English, up to 300 characters each): set from the web admin's «معلومات
 * الحساسية» section and the API, kept when an older app build leaves it out, and shown on the item sheet only when
 * filled in, in the site's language (the other one when that is empty), as plain text.
 */
class AllergyNoteTest extends TestCase
{
    use RefreshDatabase;

    private function scriptProduct(Product $product): array
    {
        app()->forgetScopedInstances();

        return collect(app(Catalog::class)->forScript()['products'])->firstWhere('id', $product->id);
    }

    public function test_every_product_starts_without_a_note(): void
    {
        $product = Product::factory()->create();

        $this->assertNull($product->fresh()->allergy_note_ar);
        $this->assertNull($product->fresh()->allergy_note_en);
        $this->assertNull($this->scriptProduct($product)['allergy']);
    }

    public function test_the_web_admin_section_saves_and_clears_it(): void
    {
        $this->actingAs(User::factory()->owner()->create());
        $product = Product::factory()->create();

        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->assertSee('معلومات الحساسية')
            ->assertSee('المحل مسؤول عن صحة هذه المعلومات')
            ->fillForm(['allergy_note_ar' => ' قد يحتوي على آثار مكسرات ', 'allergy_note_en' => 'May contain traces of nuts', 'allergens' => ['nuts']])
            ->call('save')
            ->assertHasNoFormErrors();

        $fresh = $product->fresh();
        $this->assertSame(['قد يحتوي على آثار مكسرات', 'May contain traces of nuts', ['nuts']], [$fresh->allergy_note_ar, $fresh->allergy_note_en, $fresh->allergens]);

        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm(['allergy_note_ar' => '', 'allergy_note_en' => null])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertNull($product->fresh()->allergy_note_ar);
        $this->assertNull($product->fresh()->allergy_note_en);
    }

    public function test_the_web_admin_section_is_optional_and_limited_to_300_characters(): void
    {
        $this->actingAs(User::factory()->owner()->create());
        $product = Product::factory()->create();

        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm(['allergy_note_ar' => str_repeat('ب', 301)])
            ->call('save')
            ->assertHasFormErrors(['allergy_note_ar' => 'max']);

        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm(['name_en' => 'Renamed'])
            ->call('save')
            ->assertHasNoFormErrors();
    }

    public function test_the_api_saves_clears_and_limits_it(): void
    {
        Sanctum::actingAs(User::factory()->owner()->create(), ['ops']);
        $product = Product::factory()->create();

        $this->patchJson("/api/v1/products/{$product->id}", ['allergy_note_ar' => 'قد يحتوي على آثار مكسرات', 'allergy_note_en' => 'May contain traces of nuts'])
            ->assertOk()
            ->assertJsonPath('data.allergy_note_ar', 'قد يحتوي على آثار مكسرات')
            ->assertJsonPath('data.allergy_note_en', 'May contain traces of nuts');

        $this->patchJson("/api/v1/products/{$product->id}", ['allergy_note_en' => str_repeat('a', 301)])
            ->assertUnprocessable()->assertJsonValidationErrors('allergy_note_en');
        $this->patchJson("/api/v1/products/{$product->id}", ['allergy_note_ar' => str_repeat('ب', 300)])->assertOk();

        $this->patchJson("/api/v1/products/{$product->id}", ['allergy_note_ar' => null, 'allergy_note_en' => ''])
            ->assertOk()
            ->assertJsonPath('data.allergy_note_ar', null)
            ->assertJsonPath('data.allergy_note_en', null);
    }

    public function test_an_older_app_build_that_does_not_send_it_keeps_it(): void
    {
        Sanctum::actingAs(User::factory()->owner()->create(), ['ops']);
        $product = Product::factory()->create(['allergy_note_ar' => 'قد يحتوي على آثار مكسرات', 'allergy_note_en' => 'May contain traces of nuts']);

        // The whole older form, without the new keys
        $this->patchJson("/api/v1/products/{$product->id}", [
            'name_ar' => $product->name_ar, 'name_en' => $product->name_en, 'price' => 2.5,
            'calories' => 90, 'allergens' => ['milk'], 'available' => true,
        ])->assertOk()->assertJsonPath('data.allergy_note_ar', 'قد يحتوي على آثار مكسرات');

        $this->assertSame('May contain traces of nuts', $product->fresh()->allergy_note_en);
    }

    public function test_staff_cannot_change_it(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'staff']), ['ops']);
        $product = Product::factory()->create();

        $this->patchJson("/api/v1/products/{$product->id}", ['allergy_note_ar' => 'نص'])->assertForbidden();
        $this->assertNull($product->fresh()->allergy_note_ar);
    }

    public function test_the_item_sheet_gets_it_in_the_sites_language_with_a_fallback(): void
    {
        $category = Category::factory()->create();
        $both = Product::factory()->for($category)->create(['allergy_note_ar' => 'قد يحتوي على آثار مكسرات', 'allergy_note_en' => 'May contain traces of nuts']);
        $arabicOnly = Product::factory()->for($category)->create(['allergy_note_ar' => 'فيه سمسم']);
        $englishOnly = Product::factory()->for($category)->create(['allergy_note_en' => 'Contains sesame']);

        app()->setLocale('ar');
        $this->assertSame('قد يحتوي على آثار مكسرات', $this->scriptProduct($both)['allergy']);
        $this->assertSame('فيه سمسم', $this->scriptProduct($arabicOnly)['allergy']);
        $this->assertSame('Contains sesame', $this->scriptProduct($englishOnly)['allergy']);

        app()->setLocale('en');
        $this->assertSame('May contain traces of nuts', $this->scriptProduct($both)['allergy']);
        $this->assertSame('فيه سمسم', $this->scriptProduct($arabicOnly)['allergy']);
        $this->assertSame('Contains sesame', $this->scriptProduct($englishOnly)['allergy']);
    }

    public function test_the_page_carries_the_note_as_escaped_data_never_as_html(): void
    {
        $category = Category::factory()->create();
        Product::factory()->for($category)->create(['allergy_note_ar' => '<img src=x onerror=alert(1)> مكسرات']);

        $page = $this->get('/menu')->assertOk()->getContent();

        $this->assertStringNotContainsString('<img src=x onerror=alert(1)>', $page);
        // Js::from encodes "<" and ">" (inside JSON.parse('…')), so the tag can never be read as HTML
        $this->assertStringContainsString('u003Cimg src=x onerror=alert(1)', $page);
        // The sheet escapes it when it draws it (resources/js/shop.js: esc(p.allergy))
        $this->assertStringContainsString('esc(p.allergy)', file_get_contents(resource_path('js/shop.js')));
    }
}
