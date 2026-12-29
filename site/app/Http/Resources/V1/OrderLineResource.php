<?php

namespace App\Http\Resources\V1;

use App\Models\OrderLine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin OrderLine
 */
class OrderLineResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $en = app()->getLocale() === 'en';

        return [
            'qty' => $this->qty,
            'name' => $en ? ($this->name_en ?: $this->name_ar) : $this->name_ar,
            'name_ar' => $this->name_ar,
            'name_en' => $this->name_en,
            'options' => collect($this->options)->map(fn (array $option): array => [
                'group' => $en ? ($option['group_en'] ?: $option['group_ar']) : $option['group_ar'],
                'name' => $en ? ($option['name_en'] ?: $option['name_ar']) : $option['name_ar'],
                'price' => (float) $option['price'],
            ])->values(),
            'options_text' => $this->optionsText(),
            'note' => $this->note,
            'unit_price' => (float) $this->unit_price,
            'total' => (float) $this->total,
            // The free item of a loyalty reward, at 0.00; list_price is its menu price (FEATURE-REVIEW item 13)
            'reward' => (bool) $this->reward,
            'list_price' => $this->list_price !== null ? (float) $this->list_price : null,
        ];
    }
}
