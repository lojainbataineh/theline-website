<?php

namespace App\Http\Resources\V1;

use App\Models\WaiterCall;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin WaiterCall
 */
class WaiterCallResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sales_unit' => [
                'id' => $this->sales_unit_id,
                'name' => $this->salesUnit?->name,
                'label' => $this->salesUnit?->label(),
            ],
            'note' => $this->note,
            'created_at' => $this->created_at->toIso8601String(),
            'age_minutes' => (int) $this->created_at->diffInMinutes(now()),
        ];
    }
}
