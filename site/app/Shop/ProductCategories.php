<?php

namespace App\Shop;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Which products are in which category, for the dashboard app's admin tab. A product is in its own menu section
 * (products.category_id) and in every category it is linked to (category_product), as the platform allows: #87
 * Cheesecake Frappe is in Frappe and in the hidden "offers". Products in no category at all are "other products".
 */
class ProductCategories
{
    /**
     * One row per (category, product) pair, without duplicates.
     */
    public static function members(): QueryBuilder
    {
        return DB::table('category_product')->select(['category_id', 'product_id'])
            ->union(DB::table('products')->whereNotNull('category_id')->select(['category_id', 'id as product_id']));
    }

    /**
     * Products, available products and products hidden from the menu, per category.
     *
     * @param  list<int>|null  $categoryIds  null for every category
     * @return Collection<int, array{products_count: int, available_count: int, hidden_count: int}>
     */
    public static function counts(?array $categoryIds = null): Collection
    {
        return DB::query()->fromSub(self::members(), 'members')
            ->join('products', 'products.id', '=', 'members.product_id')
            ->when($categoryIds !== null, fn (QueryBuilder $query) => $query->whereIn('members.category_id', $categoryIds))
            ->groupBy('members.category_id')
            ->get([
                'members.category_id',
                DB::raw('count(*) as products_count'),
                DB::raw('sum(case when products.available then 1 else 0 end) as available_count'),
                DB::raw('sum(case when products.listed_on_menu then 0 else 1 end) as hidden_count'),
            ])
            ->mapWithKeys(fn (object $row): array => [(int) $row->category_id => self::row($row)]);
    }

    /**
     * The same counts for the products in no category.
     *
     * @return array{products_count: int, available_count: int, hidden_count: int}
     */
    public static function otherCounts(): array
    {
        return self::row(self::inCategory(Product::query(), null)->toBase()->first([
            DB::raw('count(*) as products_count'),
            DB::raw('sum(case when available then 1 else 0 end) as available_count'),
            DB::raw('sum(case when listed_on_menu then 0 else 1 end) as hidden_count'),
        ]));
    }

    /**
     * Limits [query] to the products in the category, or to those in no category when [categoryId] is null.
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public static function inCategory(Builder $query, ?int $categoryId): Builder
    {
        if ($categoryId === null) {
            return $query->whereNull('products.category_id')->whereDoesntHave('categories');
        }

        return $query->where(fn (Builder $inside) => $inside->where('products.category_id', $categoryId)
            ->orWhereHas('categories', fn (Builder $category) => $category->where('categories.id', $categoryId)));
    }

    /**
     * The categories [product] is in: its own section first.
     *
     * @return list<int>
     */
    public static function of(Product $product): array
    {
        return collect([$product->category_id])
            ->concat($product->relationLoaded('categories') ? $product->categories->modelKeys() : $product->categories()->pluck('categories.id'))
            ->filter()->map(fn ($id): int => (int) $id)->unique()->values()->all();
    }

    /**
     * @return array{products_count: int, available_count: int, hidden_count: int}
     */
    private static function row(?object $row): array
    {
        return [
            'products_count' => (int) ($row->products_count ?? 0),
            'available_count' => (int) ($row->available_count ?? 0),
            'hidden_count' => (int) ($row->hidden_count ?? 0),
        ];
    }
}
