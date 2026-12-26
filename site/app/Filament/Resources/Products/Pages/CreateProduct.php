<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Category;
use Filament\Resources\Pages\CreateRecord;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    /**
     * "+ New product" in a section of the products list opens the form with that category chosen (?category_id=).
     */
    protected function afterFill(): void
    {
        $categoryId = request()->integer('category_id');

        if ($categoryId && Category::query()->whereKey($categoryId)->exists()) {
            $this->data['category_id'] = $categoryId;
        }
    }
}
