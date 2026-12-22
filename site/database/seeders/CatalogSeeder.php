<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\OptionGroup;
use App\Models\OptionValue;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Loads the catalogue from data/menu.json (copied into database/data/ by `php artisan shop:sync-data`).
 * Ids are the platform's, so running it again updates rows in place; rows no longer in the file are removed.
 * Images are served from public/images (made by shop:sync-data from assets/).
 */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $path = config('shop.menu_json');

        if (! is_file($path)) {
            throw new RuntimeException("Menu file not found at {$path}. Run `php artisan shop:sync-data` first.");
        }

        /** @var array{categories: list<array<string, mixed>>, products: list<array<string, mixed>>} $menu */
        $menu = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($menu): void {
            $this->seedCategories($menu['categories']);
            $this->seedProducts($menu['products']);
            $this->seedCategoryLinks($menu['categories'], $menu['products']);
        });
    }

    /**
     * @param  list<array<string, mixed>>  $categories
     */
    private function seedCategories(array $categories): void
    {
        foreach ($categories as $category) {
            Category::updateOrCreate(['id' => $category['id']], [
                'slug' => $category['slug'],
                'name_ar' => $category['name_ar'],
                'name_en' => $category['name_en'],
                'sort' => $category['sort'],
                'home_sort' => $category['home_sort'],
                'image' => $category['image'] ? "images/categories/{$category['id']}.jpg" : null,
                'image_tab' => $category['image_menu_tab'] ? "images/categories/{$category['id']}-tab.jpg" : null,
                'visible' => $category['visible'],
            ]);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $products
     */
    private function seedProducts(array $products): void
    {
        $deferred = [];

        foreach ($products as $position => $item) {
            Product::updateOrCreate(['id' => $item['id']], [
                'sku' => $item['sku'],
                'slug' => $item['slug'],
                'category_id' => $item['category_id'],
                'name_ar' => $item['name_ar'],
                'name_en' => $item['name_en'],
                'description_ar' => $item['description_ar'],
                'description_en' => $item['description_en'],
                'price' => $item['price'],
                'sale_price' => $item['sale_price'],
                'prep_time_min' => $item['prep_time_min'],
                'image' => $item['image'] ? "images/products/{$item['id']}.jpg" : null,
                'available' => $item['available'],
                'listed_on_menu' => $item['listed_on_menu'],
                'stock_qty' => $item['stock_qty'],
                'sort' => $position + 1,
            ]);

            if ($this->hasPlatformOptionIds($item['options'])) {
                $this->seedOptions($item['id'], $item['options']);
            } else {
                $deferred[] = $item;
            }
        }

        foreach ($deferred as $item) {
            $this->seedOptions($item['id'], $item['options']);
        }

        Product::whereNotIn('id', array_column($products, 'id'))->delete();
    }

    /**
     * @param  list<array<string, mixed>>  $groups
     */
    private function hasPlatformOptionIds(array $groups): bool
    {
        foreach ($groups as $group) {
            if ($group['id'] === null || in_array(null, array_column($group['values'], 'id'), true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Option groups and values keep the platform's ids. Disabled products (#88, #89) come from the admin export only,
     * whose options have no ids: those rows are matched by product and position instead, and are seeded last so their
     * new ids never take a platform id.
     *
     * @param  list<array<string, mixed>>  $groups
     */
    private function seedOptions(int $productId, array $groups): void
    {
        $keptGroups = [];

        foreach ($groups as $groupPosition => $group) {
            $match = $group['id'] !== null ? ['id' => $group['id']] : ['product_id' => $productId, 'sort' => $groupPosition + 1];
            $model = OptionGroup::updateOrCreate($match, [
                'product_id' => $productId,
                'name_ar' => $group['name_ar'],
                'name_en' => $group['name_en'],
                'type' => $group['type'] === OptionGroup::TYPE_MULTIPLE ? OptionGroup::TYPE_MULTIPLE : OptionGroup::TYPE_SINGLE,
                'required' => $group['required'],
                'sort' => $groupPosition + 1,
            ]);
            $keptGroups[] = $model->id;
            $keptValues = [];

            foreach ($group['values'] as $valuePosition => $value) {
                $valueMatch = $value['id'] !== null ? ['id' => $value['id']] : ['option_group_id' => $model->id, 'sort' => $valuePosition + 1];
                $keptValues[] = OptionValue::updateOrCreate($valueMatch, [
                    'option_group_id' => $model->id,
                    'name_ar' => $value['name_ar'],
                    'name_en' => $value['name_en'],
                    'price' => $value['price'],
                    'sort' => $valuePosition + 1,
                ])->id;
            }

            OptionValue::where('option_group_id', $model->id)->whereNotIn('id', $keptValues)->delete();
        }

        OptionGroup::where('product_id', $productId)->whereNotIn('id', $keptGroups)->delete();
    }

    /**
     * @param  list<array<string, mixed>>  $categories
     * @param  list<array<string, mixed>>  $products
     */
    private function seedCategoryLinks(array $categories, array $products): void
    {
        $order = [];
        foreach ($categories as $category) {
            foreach ($category['product_ids'] as $position => $productId) {
                $order[$category['id']][$productId] = $position + 1;
            }
        }

        foreach ($products as $item) {
            $links = [];
            foreach (array_filter(array_unique([$item['category_id'], ...$item['category_ids']])) as $categoryId) {
                $links[$categoryId] = ['sort' => $order[$categoryId][$item['id']] ?? 0];
            }
            Product::find($item['id'])->categories()->sync($links);
        }

        Category::whereNotIn('id', array_column($categories, 'id'))->delete();
    }
}
