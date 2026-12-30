<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\ProductResource;
use App\Models\Category;
use App\Models\Product;
use App\Shop\Allergens;
use App\Shop\ProductCategories;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Products from the dashboard app's admin tab: the list with availability, and adding and editing an item with the
 * same fields and limits as the web admin's product form. Item options stay in the web admin.
 */
class ProductController extends Controller
{
    /**
     * The admin tab's first screen: categories in the storefront menu's order with their product counts. Staff get
     * the menu's categories; the owner also gets the hidden ones (visible false). Products in no category come last
     * as "other products" (id null). `categories` is every category, for the product form, as in index().
     */
    public function categories(Request $request): JsonResponse
    {
        $all = Category::query()->orderByRaw('sort is null')->orderBy('sort')->orderBy('id')->get();
        $shown = $request->user()->isOwner() ? $all : $all->where('visible', true);
        $counts = ProductCategories::counts();
        $empty = ['products_count' => 0, 'available_count' => 0, 'hidden_count' => 0];

        $data = $shown->map(fn (Category $category): array => [
            'id' => $category->id,
            'name' => $category->tr('name'),
            'name_ar' => $category->name_ar,
            'name_en' => $category->name_en,
            'visible' => (bool) $category->visible,
            'image_url' => $category->image ? asset($category->image) : null,
            ...($counts[$category->id] ?? $empty),
        ])->values();

        $other = ProductCategories::otherCounts();

        if ($other['products_count'] > 0) {
            $data->push([
                'id' => null,
                'name' => __('ops.other_products'),
                'name_ar' => __('ops.other_products', [], 'ar'),
                'name_en' => __('ops.other_products', [], 'en'),
                'visible' => true,
                'image_url' => null,
                ...$other,
            ]);
        }

        return response()->json([
            'data' => $data,
            'categories' => $all->map(fn (Category $category): array => ['id' => $category->id, 'name' => $category->tr('name')])->values(),
        ]);
    }

    /**
     * Without filters: every product once, under its own category, in the admin's category and item order, plus
     * every category for the product form. With `category` (an id, or `other`), `search` or `page`: one page of
     * products in item order, each listed in every category it is in.
     */
    public function index(Request $request): JsonResponse|AnonymousResourceCollection
    {
        if ($request->hasAny(['category', 'search', 'page', 'per_page'])) {
            return $this->page($request);
        }

        $products = Product::query()->with('optionGroups.values')->orderBy('sort')->orderBy('id')->get()->groupBy('category_id');
        $categories = Category::query()->orderBy('sort')->orderBy('id')->get();

        $groups = $categories
            ->filter(fn (Category $category): bool => $products->has($category->id))
            ->map(fn (Category $category): array => [
                'id' => $category->id,
                'name' => $category->tr('name'),
                'products' => ProductResource::collection($products[$category->id]),
            ])
            ->values();

        $loose = $products->filter(fn ($items, $categoryId): bool => ! $groups->contains('id', $categoryId))->flatten();

        if ($loose->isNotEmpty()) {
            $groups->push(['id' => null, 'name' => __('ops.other_products'), 'products' => ProductResource::collection($loose)]);
        }

        return response()->json([
            'data' => $groups,
            'categories' => $categories->map(fn (Category $category): array => ['id' => $category->id, 'name' => $category->tr('name')])->values(),
        ]);
    }

    private function page(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'category' => ['sometimes', Rule::when($request->input('category') !== 'other', ['integer', 'exists:categories,id'])],
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $category = $filters['category'] ?? null;
        $search = trim((string) ($filters['search'] ?? ''));

        $products = Product::query()
            ->with(['optionGroups.values', 'categories:id'])
            ->when($category !== null, fn (Builder $query) => ProductCategories::inCategory($query, $category === 'other' ? null : (int) $category))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn (Builder $name) => $name->where('name_ar', 'like', $like)->orWhere('name_en', 'like', $like));
            })
            ->orderBy('sort')->orderBy('id')
            ->paginate($filters['per_page'] ?? 30);

        return ProductResource::collection($products);
    }

    /**
     * A new item. Its link name (slug) is made from the English name, as the platform's links are.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules(creating: true));
        $this->checkSalePrice($data, null);
        $data = $this->cleanAllergens($data);

        $product = Product::create([
            ...$data,
            'slug' => $this->uniqueSlug($data['name_en']),
            'available' => $data['available'] ?? true,
            'listed_on_menu' => $data['listed_on_menu'] ?? true,
        ]);

        if ($product->category_id) {
            $product->categories()->syncWithoutDetaching([$product->category_id => ['sort' => 999]]);
        }

        return (new ProductResource($product->fresh('optionGroups.values')))->response()->setStatusCode(201);
    }

    /**
     * Changes only the fields sent: the availability switch and stock counter, or any field of the product form.
     */
    public function update(Request $request, Product $product): ProductResource
    {
        $data = $request->validate($this->rules(creating: false));
        $this->checkSalePrice($data, $product);
        $data = $this->cleanAllergens($data);
        $before = ProductCategories::of($product);

        $product->update($data);

        if ($product->wasChanged('category_id') && $product->category_id) {
            $product->categories()->syncWithoutDetaching([$product->category_id => ['sort' => 999]]);
        }

        $product = $product->fresh(['optionGroups.values', 'categories:id']);

        return (new ProductResource($product))->additional([
            'category_counts' => $this->countsFor([...$before, ...ProductCategories::of($product)], $before === [] || ProductCategories::of($product) === []),
        ]);
    }

    /**
     * Fresh counts of the categories a change touched, so the app updates them without reloading the list.
     *
     * @param  list<int>  $categoryIds
     * @return list<array{id: int|null, products_count: int, available_count: int, hidden_count: int}>
     */
    private function countsFor(array $categoryIds, bool $withOther): array
    {
        $categoryIds = array_values(array_unique($categoryIds));
        $counts = ProductCategories::counts($categoryIds);
        $rows = array_map(fn (int $id): array => [
            'id' => $id,
            ...($counts[$id] ?? ['products_count' => 0, 'available_count' => 0, 'hidden_count' => 0]),
        ], $categoryIds);

        if ($withOther) {
            $rows[] = ['id' => null, ...ProductCategories::otherCounts()];
        }

        return $rows;
    }

    /**
     * The item's options (sugar level, size, add-ons), as the web admin's options editor: the list sent replaces the
     * current one in its order. Groups and values that keep their id are changed in place; the rest are added or
     * removed. Orders keep their own copy of the chosen options, so past orders do not change.
     */
    public function options(Request $request, Product $product): ProductResource
    {
        $data = $request->validate([
            'groups' => ['present', 'array', 'max:30'],
            'groups.*.id' => ['nullable', 'integer'],
            'groups.*.name_ar' => ['required', 'string', 'max:255'],
            'groups.*.name_en' => ['required', 'string', 'max:255'],
            'groups.*.type' => ['required', 'in:radio,select,checkbox'],
            'groups.*.required' => ['sometimes', 'boolean'],
            'groups.*.values' => ['required', 'array', 'min:1', 'max:50'],
            'groups.*.values.*.id' => ['nullable', 'integer'],
            'groups.*.values.*.name_ar' => ['required', 'string', 'max:255'],
            'groups.*.values.*.name_en' => ['required', 'string', 'max:255'],
            'groups.*.values.*.price' => ['required', 'numeric', 'min:0', 'max:999'],
        ]);

        DB::transaction(function () use ($product, $data): void {
            $groups = $product->optionGroups()->with('values')->get()->keyBy('id');
            $keptGroups = [];

            foreach ($data['groups'] as $groupSort => $groupData) {
                $fields = [
                    'name_ar' => $groupData['name_ar'],
                    'name_en' => $groupData['name_en'],
                    'type' => $groupData['type'],
                    'required' => $groupData['required'] ?? false,
                    'sort' => $groupSort,
                ];
                $group = $groups->get($groupData['id'] ?? 0);
                $group ? $group->update($fields) : $group = $product->optionGroups()->create($fields);
                $keptGroups[] = $group->id;

                $values = $group->relationLoaded('values') ? $group->values->keyBy('id') : collect();
                $keptValues = [];

                foreach ($groupData['values'] as $valueSort => $valueData) {
                    $valueFields = [
                        'name_ar' => $valueData['name_ar'],
                        'name_en' => $valueData['name_en'],
                        'price' => $valueData['price'],
                        'sort' => $valueSort,
                    ];
                    $value = $values->get($valueData['id'] ?? 0);
                    $value ? $value->update($valueFields) : $value = $group->values()->create($valueFields);
                    $keptValues[] = $value->id;
                }

                $group->values()->whereNotIn('id', $keptValues)->delete();
            }

            $product->optionGroups()->whereNotIn('id', $keptGroups)->delete();
        });

        return new ProductResource($product->fresh('optionGroups.values'));
    }

    /**
     * The item's photo, stored where the web admin stores uploads. The app sends it already resized to 640 px wide.
     */
    public function image(Request $request, Product $product): ProductResource
    {
        $request->validate(['image' => ['required', 'image', 'max:4096']]);

        $product->update(['image' => Storage::disk('site_images')->putFile('images/uploads/products', $request->file('image'))]);

        return new ProductResource($product->fresh('optionGroups.values'));
    }

    /**
     * The web admin's product form limits.
     *
     * @return array<string, list<string>>
     */
    private function rules(bool $creating): array
    {
        $required = $creating ? 'required' : 'sometimes';

        return [
            'name_ar' => [$required, 'string', 'max:255'],
            'name_en' => [$required, 'string', 'max:255'],
            'description_ar' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'description_en' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'category_id' => ['sometimes', 'nullable', 'integer', 'exists:categories,id'],
            'price' => [$required, 'numeric', 'min:0', 'max:999'],
            'sale_price' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:999'],
            'sale_starts_at' => ['sometimes', 'nullable', 'date'],
            'sale_ends_at' => ['sometimes', 'nullable', 'date'],
            'cost_price' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:999'],
            'prep_time_min' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:240'],
            'calories' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:5000'],
            'allergens' => ['sometimes', 'nullable', 'array'],
            'allergens.*' => ['string', 'distinct', Rule::in(Allergens::ALL)],
            // Optional allergy note; "sometimes": an older app build that does not send it leaves it as it is
            'allergy_note_ar' => ['sometimes', 'nullable', 'string', 'max:300'],
            'allergy_note_en' => ['sometimes', 'nullable', 'string', 'max:300'],
            'stock_qty' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:100000'],
            'available' => ['sometimes', 'boolean'],
            'listed_on_menu' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Allergens are kept in the fixed list's order; none = null (nothing shown on the item sheet).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function cleanAllergens(array $data): array
    {
        if (array_key_exists('allergens', $data)) {
            $data['allergens'] = Allergens::clean($data['allergens']) ?: null;
        }
        foreach (['allergy_note_ar', 'allergy_note_en'] as $key) {
            if (array_key_exists($key, $data)) {
                $data[$key] = filled($data[$key]) ? trim((string) $data[$key]) : null;
            }
        }

        return $data;
    }

    /**
     * A sale price must be lower than the price (also when only one of them is changed).
     *
     * @param  array<string, mixed>  $data
     */
    private function checkSalePrice(array $data, ?Product $product): void
    {
        $sale = array_key_exists('sale_price', $data) ? $data['sale_price'] : $product?->sale_price;
        $price = $data['price'] ?? $product?->price;

        // An offer window: the end after the start (also when only one of them is sent)
        $starts = array_key_exists('sale_starts_at', $data) ? $data['sale_starts_at'] : $product?->sale_starts_at;
        $ends = array_key_exists('sale_ends_at', $data) ? $data['sale_ends_at'] : $product?->sale_ends_at;
        if ($starts !== null && $ends !== null && Carbon::parse($ends)->lte(Carbon::parse($starts))) {
            throw ValidationException::withMessages(['sale_ends_at' => __('validation.after', [
                'attribute' => __('admin.product.sale_ends'),
                'date' => __('admin.product.sale_starts'),
            ])]);
        }

        if ($sale !== null && $price !== null && (float) $sale >= (float) $price) {
            throw ValidationException::withMessages(['sale_price' => __('validation.lt.numeric', [
                'attribute' => __('admin.product.sale_price'),
                'value' => __('admin.product.price'),
            ])]);
        }
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'product';
        $slug = $base;

        for ($n = 2; Product::where('slug', $slug)->exists(); $n++) {
            $slug = $base.'-'.$n;
        }

        return $slug;
    }
}
