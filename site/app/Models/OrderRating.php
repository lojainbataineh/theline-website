<?php

namespace App\Models;

use App\Enums\RatingStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A customer's rating of one completed order (FEATURE-REVIEW item 4). One per order; the customer's words are never
 * edited. New ratings wait for the shop's approval (status); approved ones show on «نبذة عنا» with the first name only.
 */
class OrderRating extends Model
{
    /** The quick reasons a customer can tick; labels in lang/{ar,en}/orders.php rating.reasons. */
    public const REASONS = ['taste', 'speed', 'service', 'place', 'price'];

    /** 1 and 2 stars are marked for the owner. */
    public const LOW = 2;

    protected $fillable = ['order_id', 'customer_id', 'stars', 'reasons', 'comment', 'status', 'status_at', 'status_by'];

    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return [
            'stars' => 'integer',
            'reasons' => 'array',
            'status' => RatingStatus::class,
            'status_at' => 'datetime',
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

    public function statusUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'status_by');
    }

    /** @param Builder<OrderRating> $query */
    public function scopeApproved(Builder $query): void
    {
        $query->where('status', RatingStatus::Approved->value);
    }

    /**
     * What «نبذة عنا» shows: approved only, the one approved last first. Ordering by the approval (not by the rating's
     * own date) is what makes a rating appear at once: an older rating approved today is not pushed out by newer ones.
     *
     * @param  Builder<OrderRating>  $query
     */
    public function scopeForSite(Builder $query): void
    {
        $query->where('status', RatingStatus::Approved->value)->orderByDesc('status_at')->orderByDesc('id');
    }

    /**
     * The owner's list: the ones waiting for a decision first, then all the others; newest first in each.
     *
     * @param  Builder<OrderRating>  $query
     */
    public function scopeInboxOrder(Builder $query): void
    {
        $query->orderByRaw('case when status = ? then 0 else 1 end', [RatingStatus::Pending->value])->orderByDesc('id');
    }

    public static function pendingCount(): int
    {
        return self::query()->where('status', RatingStatus::Pending->value)->count();
    }

    /** Approve, hide or send back to waiting; who did it and when are kept. */
    public function moveTo(RatingStatus $status, ?User $by): void
    {
        $this->update(['status' => $status, 'status_at' => now(), 'status_by' => $by?->id]);
    }

    /** The name the site shows with an approved rating: the customer's first name only. */
    public function publicName(): string
    {
        $name = trim((string) ($this->order?->customer_name ?? $this->customer?->name));

        return $name === '' ? __('pages.about.rating_guest') : (string) strtok($name, ' ');
    }

    /** @return array<string, int> how many ratings are in each status, and all of them */
    public static function statusCounts(): array
    {
        $counts = self::query()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status')->map(fn ($n): int => (int) $n);

        return ['all' => $counts->sum()] + collect(RatingStatus::cases())->mapWithKeys(fn (RatingStatus $s): array => [$s->value => $counts[$s->value] ?? 0])->all();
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
