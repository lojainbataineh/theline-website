<?php

namespace App\Http\Resources\V1;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A menu item as the dashboard app's admin tab shows and edits it.
 *
 * @mixin Product
 */
class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->tr('name'),
            'name_ar' => $this->name_ar,
            'name_en' => $this->name_en,
            'description_ar' => $this->description_ar,
            'description_en' => $this->description_en,
            'category_id' => $this->category_id,
            'price' => (float) $this->price,
            'sale_price' => $this->sale_price === null ? null : (float) $this->sale_price,
            'cost_price' => $this->cost_price === null ? null : (float) $this->cost_price,
            'prep_time_min' => $this->prep_time_min,
            'image_url' => $this->imageUrl(),
            'has_image' => filled($this->image),
            'available' => (bool) $this->available,
            'listed_on_menu' => (bool) $this->listed_on_menu,
            'stock_qty' => $this->stock_qty,
        ];
    }
}
