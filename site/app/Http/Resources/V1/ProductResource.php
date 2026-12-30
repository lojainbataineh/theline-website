<?php

namespace App\Http\Resources\V1;

use App\Models\OptionGroup;
use App\Models\OptionValue;
use App\Models\Product;
use App\Shop\Allergens;
use App\Shop\ProductCategories;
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
            'sale_starts_at' => $this->sale_starts_at?->format('Y-m-d H:i'),
            'sale_ends_at' => $this->sale_ends_at?->format('Y-m-d H:i'),
            'on_offer' => $this->resource->onOffer(),
            'cost_price' => $this->cost_price === null ? null : (float) $this->cost_price,
            'prep_time_min' => $this->prep_time_min,
            // Calories and allergens (protocol Step 10, item 33); new keys, older app builds ignore them
            'calories' => $this->calories,
            'allergens' => Allergens::clean($this->allergens),
            'allergy_note_ar' => $this->allergy_note_ar,
            'allergy_note_en' => $this->allergy_note_en,
            'image_url' => $this->imageUrl(),
            'has_image' => filled($this->image),
            'available' => (bool) $this->available,
            'listed_on_menu' => (bool) $this->listed_on_menu,
            'stock_qty' => $this->stock_qty,
            // Every category the product is in (its own section first), when the list was asked by category or search.
            'category_ids' => $this->whenLoaded('categories', fn (): array => ProductCategories::of($this->resource)),
            'option_groups' => $this->whenLoaded('optionGroups', fn () => $this->optionGroups->map(fn (OptionGroup $group): array => [
                'id' => $group->id,
                'name_ar' => $group->name_ar,
                'name_en' => $group->name_en,
                'type' => $group->type,
                'required' => (bool) $group->required,
                'values' => $group->values->map(fn (OptionValue $value): array => [
                    'id' => $value->id,
                    'name_ar' => $value->name_ar,
                    'name_en' => $value->name_en,
                    'price' => (float) $value->price,
                ])->values(),
            ])->values()),
        ];
    }
}
