<?php

namespace App\Http\Resources\V1;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A category for the dashboard app's categories screen (docs/API.md, "Categories (owner)").
 *
 * @mixin Category
 */
class CategoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $sectionCount = (int) ($this->section_products_count ?? $this->sectionProducts()->count());
        $linkedCount = (int) ($this->products_count ?? $this->products()->count());

        return [
            'id' => $this->id,
            'name' => $this->tr('name'),
            'name_ar' => $this->name_ar,
            'name_en' => $this->name_en,
            'slug' => $this->slug,
            'visible' => (bool) $this->visible,
            'sort' => $this->sort,
            'home_sort' => $this->home_sort,
            'image_url' => $this->image ? asset($this->image) : null,
            'image_tab_url' => $this->image_tab ? asset($this->image_tab) : null,
            'products_count' => $sectionCount,
            'can_delete' => $sectionCount === 0 && $linkedCount === 0,
        ];
    }
}
