<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Categories\Pages\ManageCategories;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\Category;
use App\Models\Product;
use App\Shop\Catalog;
use Database\Seeders\CatalogSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

/**
 * The products list in one section per category, and "New category" in the product form.
 */
class ProductSectionsAdminTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);
        App::setLocale('ar');
    }

    public function test_every_product_is_listed_in_its_category_section_in_menu_order_with_no_category_last(): void
    {
        $this->asOwner();
        $before = Product::query()->pluck('category_id', 'id');
        $sections = Category::query()->whereIn('id', $before->filter()->unique())->orderBy('sort')->orderBy('id')->get();

        $page = Livewire::test(ListProducts::class)
            ->assertCanSeeTableRecords(Product::all())
            ->assertCountTableRecords(Product::count());

        $titles = $sections->map(fn (Category $category): string => $category->name_ar)->all();
        $titles[] = 'بدون تصنيف';
        $page->assertSeeInOrder($titles);

        $first = $sections->first();
        $page->assertSee(trans_choice('admin.category.count', $first->sectionProducts()->count(), ['count' => $first->sectionProducts()->count()]))
            ->assertSee('/admin/products/create?category_id='.$first->id, escape: false);

        // Showing the list never moves or changes a product.
        $this->assertEquals($before, Product::query()->pluck('category_id', 'id'));
    }

    public function test_the_list_takes_a_few_queries_whatever_the_number_of_products_and_categories(): void
    {
        $this->asOwner();

        DB::enableQueryLog();
        Livewire::test(ListProducts::class)->assertCountTableRecords(Product::count());
        $queries = count(DB::getQueryLog());

        $this->assertGreaterThan(30, Product::count());
        $this->assertLessThan(20, $queries, "The products list ran {$queries} queries.");
    }

    public function test_search_covers_every_category_and_opens_the_sections_with_matches(): void
    {
        $this->asOwner();
        $match = Product::query()->whereNotNull('category_id')->firstOrFail();
        $other = Product::query()->where('category_id', '!=', $match->category_id)->firstOrFail();

        $page = Livewire::test(ListProducts::class)
            ->assertSet('sectionsOpenedFor', '')
            ->searchTable($match->name_ar)
            ->assertCanSeeTableRecords([$match])
            ->assertCanNotSeeTableRecords([$other]);
        $this->assertNotSame('', $page->get('sectionsOpenedFor'));

        $page->searchTable('')->assertSet('sectionsOpenedFor', '');
    }

    public function test_the_category_filter_shows_one_section(): void
    {
        $this->asOwner();
        $category = Category::has('sectionProducts')->firstOrFail();

        Livewire::test(ListProducts::class)
            ->filterTable('category_id', $category->id)
            ->assertCanSeeTableRecords($category->sectionProducts)
            ->assertCountTableRecords($category->sectionProducts()->count());
    }

    public function test_new_product_from_a_section_starts_in_that_category(): void
    {
        $this->asOwner();
        $category = Category::has('sectionProducts')->firstOrFail();

        Livewire::withQueryParams(['category_id' => $category->id])
            ->test(CreateProduct::class)
            ->assertSchemaStateSet(['category_id' => $category->id]);

        Livewire::withQueryParams(['category_id' => 999999])
            ->test(CreateProduct::class)
            ->assertSchemaStateSet(['category_id' => null]);
    }

    public function test_the_owner_adds_a_category_from_the_product_form_and_it_is_chosen_without_losing_the_form(): void
    {
        $this->asOwner();
        $products = Product::count();
        $last = (int) Category::max('sort');

        $form = Livewire::test(CreateProduct::class)
            ->fillForm(['name_ar' => 'شاي بالنعنع', 'name_en' => 'Mint tea', 'slug' => 'mint-tea', 'price' => 1.5, 'optionGroups' => []])
            ->callAction(TestAction::make('createOption')->schemaComponent('category_id'), data: [
                'name_ar' => 'شاي',
                'name_en' => 'Tea',
                'slug' => 'tea',
                'visible' => true,
            ])
            ->assertHasNoActionErrors();

        $category = Category::where('slug', 'tea')->firstOrFail();
        $this->assertSame($last + 1, $category->sort);
        $form->assertSchemaStateSet(['category_id' => $category->id, 'name_ar' => 'شاي بالنعنع', 'name_en' => 'Mint tea', 'price' => 1.5]);
        $this->assertSame($products, Product::count());

        // An empty category stays off the menu; with an available product it shows in its place.
        $this->assertNotContains($category->id, (new Catalog)->sections()->pluck('id'));

        $form->fillForm(['available' => true, 'listed_on_menu' => true])->call('create')->assertHasNoFormErrors();

        $this->assertSame($category->id, Product::where('slug', 'mint-tea')->value('category_id'));
        $sections = (new Catalog)->sections();
        $this->assertSame($category->id, $sections->last()->id, 'A new category goes last on the menu.');
        $this->assertSame(['شاي بالنعنع'], $sections->last()->sectionProducts->pluck('name_ar')->all());
        $this->get('/menu')->assertOk()->assertSee('شاي بالنعنع');
    }

    public function test_the_owner_adds_a_category_while_editing_a_product(): void
    {
        $this->asOwner();
        $product = Product::query()->whereNotNull('category_id')->firstOrFail();

        Livewire::test(EditProduct::class, ['record' => $product->id])
            ->fillForm(['price' => 7.5])
            ->callAction(TestAction::make('createOption')->schemaComponent('category_id'), data: [
                'name_ar' => 'موسمي',
                'name_en' => 'Seasonal',
                'slug' => 'seasonal',
                'visible' => true,
            ])
            ->assertHasNoActionErrors()
            ->assertSchemaStateSet(['category_id' => Category::where('slug', 'seasonal')->value('id'), 'price' => 7.5])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('7.50', $product->fresh()->price);
        $this->assertSame('seasonal', $product->fresh()->category->slug);
    }

    public function test_a_category_name_that_already_exists_is_refused_in_arabic(): void
    {
        $this->asOwner();
        $existing = Category::query()->orderBy('id')->firstOrFail();
        $categories = Category::count();

        Livewire::test(CreateProduct::class)
            ->callAction(TestAction::make('createOption')->schemaComponent('category_id'), data: [
                'name_ar' => $existing->name_ar,
                'name_en' => mb_strtoupper($existing->name_en),
                'slug' => 'another-slug',
            ])
            ->assertHasActionErrors(['name_ar' => 'unique', 'name_en' => 'unique'])
            ->tap(fn ($page) => $this->assertContains(
                'يوجد تصنيف اسمه بالعربية «'.$existing->name_ar.'». اختر اسماً آخر.',
                $page->errors()->all(),
            ));

        $this->assertSame($categories, Category::count());
    }

    public function test_editing_a_category_keeps_its_own_name(): void
    {
        $this->asOwner();
        $category = Category::query()->orderBy('id')->firstOrFail();

        Livewire::test(ManageCategories::class)
            ->callAction(TestAction::make('edit')->table($category), data: ['name_ar' => $category->name_ar, 'sort' => 40])
            ->assertHasNoActionErrors();

        $this->assertSame(40, $category->fresh()->sort);
    }

    public function test_staff_are_refused_by_the_category_policy(): void
    {
        $staff = $this->asStaff();

        $this->assertFalse($staff->can('create', Category::class));
        $this->get('/admin/products')->assertForbidden();
        $this->get('/admin/products/create')->assertForbidden();
    }

    public function test_new_category_follows_the_category_policy_not_just_the_page(): void
    {
        $this->asOwner();
        // Only the category policy says no: the owner may still create products.
        Gate::before(fn ($user, string $ability, array $arguments): ?bool => $ability === 'create' && ($arguments[0] ?? null) === Category::class ? false : null);
        $this->assertTrue(auth()->user()->can('create', Product::class));

        Livewire::test(CreateProduct::class)
            ->assertActionHidden(TestAction::make('createOption')->schemaComponent('category_id'));
    }
}
