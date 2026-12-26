<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\ProductResource;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Products from the dashboard app's admin tab: the list with availability, and adding and editing an item with the
 * same fields and limits as the web admin's product form. Item options stay in the web admin.
 */
class ProductController extends Controller
{
    /**
     * Every product once, under its own category, in the admin's category and item order, plus every category for
     * the product form.
     */
    public function index(): JsonResponse
    {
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

    /**
     * A new item. Its link name (slug) is made from the English name, as the platform's links are.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules(creating: true));
        $this->checkSalePrice($data, null);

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

        $product->update($data);

        if ($product->wasChanged('category_id') && $product->category_id) {
            $product->categories()->syncWithoutDetaching([$product->category_id => ['sort' => 999]]);
        }

        return new ProductResource($product->fresh('optionGroups.values'));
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
            'cost_price' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:999'],
            'prep_time_min' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:240'],
            'stock_qty' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:100000'],
            'available' => ['sometimes', 'boolean'],
            'listed_on_menu' => ['sometimes', 'boolean'],
        ];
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
