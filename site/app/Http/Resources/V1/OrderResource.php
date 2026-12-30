<?php

namespace App\Http\Resources\V1;

use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderStatusChange;
use App\Shop\Loyalty\Points;
use App\Shop\OrderTimes;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One order for the dashboard app: the live card fields always; address, history and receipt on the detail
 * endpoint (when the relations are loaded).
 *
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $next = $this->status->next($this->channel);

        return [
            'id' => $this->id,
            'number' => $this->number,
            'reference' => $this->reference,
            'created_at' => $this->created_at->toIso8601String(),
            'age_minutes' => (int) $this->created_at->diffInMinutes(now()),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'next_status' => $this->status->isOpen() && $next ? $next->value : null,
            'next_label' => $this->status->isOpen() && $next ? __('admin.order.next.'.$next->value) : null,
            'can_cancel' => $this->status->isOpen(),
            'channel' => $this->channel->value,
            'channel_label' => $this->channel->label(),
            'place' => $this->channel === OrderChannel::Pickup ? null : $this->placeLabel(),
            'sales_unit' => $this->sales_unit_id ? [
                'id' => $this->sales_unit_id,
                'name' => $this->sales_unit_name,
                'label' => $this->salesUnit?->label(),
                'table_code' => $this->table_code,
                'people' => $this->people,
            ] : null,
            'customer' => ['name' => $this->customer_name, 'phone' => $this->customer_phone],
            'payment' => [
                'method' => $this->payment_method->value,
                'method_label' => $this->payment_method->label(),
                'status' => $this->payment_status->value,
                'status_label' => $this->payment_status->label(),
                'reference' => $this->payment_reference,
                'note' => $this->payment_note,
                'receipt_url' => $this->receipt_path ? route('api.v1.orders.receipt', $this->resource) : null,
            ],
            'lines' => OrderLineResource::collection($this->whenLoaded('lines')),
            'notes' => $this->notes,
            // The checkout's terms box (legal-pages step); null on older orders. Older apps ignore it.
            'terms' => $this->terms_version !== null ? [
                'version' => $this->terms_version,
                'accepted_at' => $this->terms_accepted_at?->toIso8601String(),
            ] : null,
            'prep_minutes' => $this->prep_minutes,
            // Order times (protocol Step 10, item 12). New keys only; older app builds keep reading prep_minutes.
            'time' => [
                'estimate_minutes' => $this->estimate_minutes,
                'drive_minutes' => $this->drive_minutes,
                'accept_minutes' => OrderTimes::acceptMinutes($this->resource),
                'promised_at' => $this->promised_at?->toIso8601String(),
                'promised_clock' => $this->promised_at ? OrderTimes::clock($this->promised_at) : null,
                'minutes_left' => OrderTimes::minutesLeft($this->resource),
                'late' => OrderTimes::isLate($this->resource),
                'can_change' => OrderTimes::canChange($this->resource) && $this->promised_at !== null,
                'step' => OrderTimes::STEP,
            ],
            'totals' => [
                'subtotal' => (float) $this->subtotal,
                'delivery_fee' => (float) $this->delivery_fee,
                'person_fee' => (float) $this->person_fee,
                'discount' => (float) $this->discount,
                // «تبديل النقاط»: part of `discount`, shown on its own line (new keys; older builds read `discount`)
                'points_discount' => (float) $this->points_discount,
                'other_discount' => $this->otherDiscount(),
                'total' => (float) $this->total,
            ],
            // Loyalty (FEATURE-REVIEW item 13). New keys only, so older app builds keep working; null while points were off.
            'loyalty' => $this->hasLoyalty() || $this->reward !== null || (int) $this->points_redeemed > 0 ? [
                'points' => (int) $this->loyalty_points,
                'state' => match (true) {
                    $this->status === OrderStatus::Completed => 'added',
                    $this->status === OrderStatus::Cancelled => 'none',
                    default => 'pending',
                },
                'reward' => $this->reward ? [
                    'name' => $this->rewardName(),
                    'type' => $this->reward['type'] ?? null,
                    'points' => (int) $this->reward_points,
                    'value' => (float) $this->reward_value,
                ] : null,
                'redeem' => (int) $this->points_redeemed > 0 ? [
                    'points' => (int) $this->points_redeemed,
                    'discount' => (float) $this->points_discount,
                    'label' => $this->pointsDiscountLabel(),
                    'mode' => $this->points_redeem['mode'] ?? null,
                    'returned' => $this->status === OrderStatus::Cancelled,
                ] : null,
                // The balance on one order's page only, so order lists stay one query
                'balance' => $this->customer_id && $request->routeIs('api.v1.orders.show') ? Points::balance($this->customer_id) : null,
            ] : null,
            'address' => $this->when($this->channel === OrderChannel::Delivery, fn (): array => [
                'building' => $this->address['building'] ?? null,
                'street' => $this->address['street'] ?? null,
                'apartment' => $this->address['apartment'] ?? null,
                'floor' => $this->address['floor'] ?? null,
                'directions' => $this->address['directions'] ?? null,
                'distance_km' => $this->distance_km !== null ? (float) $this->distance_km : null,
                'distance_estimated' => $this->distanceEstimated(),
                'lat' => $this->address['lat'] ?? null,
                'lng' => $this->address['lng'] ?? null,
                'map_url' => $this->resource->mapUrl(),
            ]),
            'car' => $this->when($this->channel === OrderChannel::Street, fn (): array => [
                'type' => $this->car_type,
                'color' => $this->car_color,
            ]),
            'history' => $this->whenLoaded('statusChanges', fn () => $this->statusChanges->map(fn (OrderStatusChange $change): array => [
                'status' => $change->to_status->value,
                // A time change keeps the status and carries its words here ("الوقت +5 د · الموعد الجديد 9:45 م")
                'status_label' => $change->label(),
                'kind' => $change->isTimeChange() ? 'time' : 'status',
                'minutes' => $change->minutes,
                'promised_at' => $change->promised_at?->toIso8601String(),
                'at' => $change->created_at->toIso8601String(),
                'by' => $change->user?->name,
                'reason' => $change->reason,
            ])->values()),
        ];
    }
}
