<?php

namespace App\Shop;

use App\Models\Category;
use App\Models\OptionGroup;
use App\Models\OptionValue;
use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * The menu as the storefront shows it: visible categories in the platform's order, each with the items of its
 * section (orderable ones and the ones shown as unavailable). Items off the menu never show in a section; available
 * ones are still in the script catalogue so their old links open the item sheet.
 */
class Catalog
{
    /** @var Collection<int, Category>|null */
    private ?Collection $sections = null;

    /** @var Collection<int, Product>|null */
    private ?Collection $offMenu = null;

    /**
     * @return Collection<int, Category>
     */
    public function sections(): Collection
    {
        return $this->sections ??= Category::query()
            ->onMenu()
            ->with(['sectionProducts' => fn ($query) => $query->onMenu()->with('optionGroups.values')])
            ->get()
            ->filter(fn (Category $category): bool => $category->sectionProducts->isNotEmpty())
            ->values();
    }

    /**
     * @return Collection<int, Product>
     */
    public function products(): Collection
    {
        return $this->sections()->flatMap->sectionProducts->values();
    }

    public function product(int $id): ?Product
    {
        return $this->products()->firstWhere('id', $id) ?? $this->offMenu()->firstWhere('id', $id);
    }

    /**
     * Available items on no menu section (#1 Latte): orderable from their old /product link only, as on the platform.
     *
     * @return Collection<int, Product>
     */
    public function offMenu(): Collection
    {
        return $this->offMenu ??= Product::query()
            ->where('listed_on_menu', false)
            ->where('available', true)
            ->with('optionGroups.values')
            ->orderBy('sort')
            ->get();
    }

    /**
     * Products on offer now, for the menu's "Offers" section at the top; empty when none runs, so it disappears.
     *
     * @return Collection<int, Product>
     */
    public function offers(): Collection
    {
        return $this->products()->filter(fn (Product $product): bool => $product->onOffer() && $product->isOrderable())->unique('id')->values();
    }

    /**
     * What the storefront scripts need (item sheet, story buttons, prices), in the current language.
     *
     * @return array{categories: list<array<string, mixed>>, products: list<array<string, mixed>>}
     */
    public function forScript(): array
    {
        return [
            'categories' => $this->sections()->map(fn (Category $category): array => [
                'id' => $category->id,
                'name' => $category->tr('name'),
                'img' => $category->image_tab ? asset($category->image_tab) : null,
                'orderable' => $category->sectionProducts->contains->isOrderable(),
            ])->all(),
            'products' => $this->products()->concat($this->offMenu())->map(fn (Product $product): array => [
                'id' => $product->id,
                'cat' => $product->category_id,
                'name' => $product->tr('name'),
                'desc' => $product->tr('description'),
                'price' => $product->unitPrice(),
                // The price struck through while an offer runs (FEATURE-REVIEW item 11)
                'was' => $product->onOffer() ? $product->listPrice() : null,
                'prep' => $product->prep_time_min,
                // Calories and allergens (protocol Step 10, item 33): null / empty when not filled in, and then not shown
                'kcal' => $product->calories ?: null,
                'allergens' => Allergens::labels($product->allergens),
                // The free-text allergy note in the site's language (the other one when empty); null when both are
                'allergy' => $product->allergyNote() ?: null,
                'available' => $product->isOrderable(),
                'listed' => $product->listed_on_menu,
                'stock' => $product->stockLimit(),
                'img' => $product->imageUrl(),
                'options' => $product->optionGroups->map(fn (OptionGroup $group): array => [
                    'id' => $group->id,
                    'name' => $group->tr('name'),
                    'type' => $group->type,
                    'required' => $group->required,
                    'values' => $group->values->map(fn (OptionValue $value): array => [
                        'id' => $value->id,
                        'name' => $value->tr('name'),
                        'price' => (float) $value->price,
                    ])->all(),
                ])->all(),
            ])->all(),
        ];
    }
}
