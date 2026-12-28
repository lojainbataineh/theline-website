<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A customer's rating of one completed order (FEATURE-REVIEW item 4). One per order, never edited, never public.
 */
class OrderRating extends Model
{
    /** The quick reasons a customer can tick; labels in lang/{ar,en}/orders.php rating.reasons. */
    public const REASONS = ['taste', 'speed', 'service', 'place', 'price'];

    /** 1 and 2 stars are marked for the owner. */
    public const LOW = 2;

    protected $fillable = ['order_id', 'customer_id', 'stars', 'reasons', 'comment'];

    protected function casts(): array
    {
        return [
            'stars' => 'integer',
            'reasons' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function isLow(): bool
    {
        return $this->stars <= self::LOW;
    }

    /** @return list<string> */
    public function reasonLabels(?string $locale = null): array
    {
        return array_map(fn (string $r): string => __('orders.rating.reasons.'.$r, [], $locale), $this->reasons ?? []);
    }

    /** @return array{average: float|null, count: int, low: int} */
    public static function lastDays(int $days = 30): array
    {
        $q = self::query()->where('created_at', '>=', now()->subDays($days));

        return [
            'average' => ($avg = (clone $q)->avg('stars')) !== null ? round((float) $avg, 1) : null,
            'count' => (clone $q)->count(),
            'low' => (clone $q)->where('stars', '<=', self::LOW)->count(),
        ];
    }
}
