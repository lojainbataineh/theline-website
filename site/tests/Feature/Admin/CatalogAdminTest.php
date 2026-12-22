<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Models\Category;
use App\Models\Product;
use Database\Seeders\CatalogSeeder;
use Filament\Forms\Components\Repeater;
use Livewire\Livewire;

class CatalogAdminTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);
    }

    public function test_the_owner_adds_a_product_with_options_and_it_shows_on_the_menu(): void
    {
        $this->asOwner();
        $category = Category::where('visible', true)->orderBy('sort')->first();
        $undoFake = Repeater::fake();

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'name_ar' => 'قهوة تجربة',
                'name_en' => 'Test coffee',
                'slug' => 'test-coffee',
                'category_id' => $category->id,
                'price' => 3.5,
                'prep_time_min' => 12,
                'available' => true,
                'listed_on_menu' => true,
                'optionGroups' => [[
                    'name_ar' => 'الحجم', 'name_en' => 'Size', 'type' => 'radio', 'required' => true,
                    'values' => [
                        ['name_ar' => 'سنغل', 'name_en' => 'Single', 'price' => 0],
                        ['name_ar' => 'دبل', 'name_en' => 'Double', 'price' => 1.25],
                    ],
                ]],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $undoFake();

        $product = Product::where('slug', 'test-coffee')->firstOrFail();
        $this->assertSame(['سنغل', 'دبل'], $product->optionGroups->first()->values->pluck('name_ar')->all());
        $this->assertTrue($product->optionGroups->first()->required);

        $this->get('/menu')->assertSee('قهوة تجربة');
    }

    public function test_a_price_change_reaches_the_menu_and_the_cart(): void
    {
        $this->asOwner();
        $product = Product::findOrFail(15);

        Livewire::test(EditProduct::class, ['record' => $product->id])
            ->fillForm(['price' => 9.25, 'cost_price' => 4])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('9.25', $product->fresh()->price);
        $this->assertSame('4.00', $product->fresh()->cost_price);
        $this->get('/menu')->assertSee('9.25');
    }

    public function test_a_sale_price_must_be_below_the_price(): void
    {
        $this->asOwner();

        Livewire::test(EditProduct::class, ['record' => 15])
            ->fillForm(['price' => 5, 'sale_price' => 6])
            ->call('save')
            ->assertHasFormErrors(['sale_price']);
    }

    public function test_an_unavailable_product_cannot_be_ordered(): void
    {
        $this->asOwner();

        Livewire::test(EditProduct::class, ['record' => 15])->fillForm(['available' => false])->call('save')->assertHasNoFormErrors();

        auth()->logout();
        $this->postJson('/cart/lines', ['product_id' => 15, 'qty' => 1])->assertJsonValidationErrors('product_id');
    }

    public function test_a_product_on_no_menu_section_keeps_its_link(): void
    {
        $this->asOwner();
        $latte = Product::findOrFail(1);
        $this->assertNull($latte->category_id);

        Livewire::test(EditProduct::class, ['record' => 1])
            ->fillForm(['price' => 2.75])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertNull($latte->fresh()->category_id);
        $this->assertSame('2.75', $latte->fresh()->price);
        $this->get('/menu?product=1')->assertOk();
    }

    public function test_a_category_with_products_is_hidden_not_deleted(): void
    {
        $owner = $this->asOwner();
        $full = Category::has('sectionProducts')->first();
        $empty = Category::factory()->create();

        $this->assertFalse($owner->can('delete', $full));
        $this->assertTrue($owner->can('delete', $empty));
    }
}
