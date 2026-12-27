<?php

namespace App\Http\Resources\V1;

use App\Models\SalesUnit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin SalesUnit
 */
class SalesUnitResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kind' => $this->kind->value,
            'kind_label' => $this->kind->getLabel(),
            'number' => $this->number,
            'code' => $this->code,
            'name' => $this->name,
            'label' => $this->label(),
            'active' => $this->active,
            'qr_url' => $this->qrUrl(),
            'qr_svg_url' => route('api.v1.sales-units.qr', $this->resource),
            'orders_count' => (int) ($this->orders_count ?? 0),
            'can_delete' => (int) ($this->orders_count ?? 0) === 0,
        ];
    }
}
