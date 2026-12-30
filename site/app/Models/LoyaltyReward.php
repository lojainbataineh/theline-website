<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\RewardType;
use App\Models\Concerns\HasTranslations;
use Database\Factories\LoyaltyRewardFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A reward a customer takes for their points (FEATURE-REVIEW item 13): a discount in JOD, a free menu item or free
 * delivery. The owner (with the loyalty permission) creates, orders and stops them; an ended or stopped reward is
 * never offered. Money is kept in fils.
 */
class LoyaltyReward extends Model
{
    /** @use HasFactory<LoyaltyRewardFactory> */
    use HasFactory, HasTranslations;

    protected $fillable = [
        'type', 'points', 'name_ar', 'name_en', 'text_ar', 'text_en', 'image', 'discount_fils', 'product_id',
        'ends_on', 'per_customer_limit', 'active', 'sort',
    ];

    protected function casts(): array
    {
        return [
            'type' => RewardType::class,
            'points' => 'integer',
            'discount_fils' => 'integer',
            'ends_on' => 'date',
            'per_customer_limit' => 'integer',
            'active' => 'boolean',
            'sort' => 'integer',
        ];
    }

    /** Active, not past its end date, in the owner's order. */
    #[Scope]
    protected function offered(Builder $query): void
    {
        $query->where('active', true)
            // Free delivery is never offered while the shop has home delivery off
            ->when(! config('shop.delivery.enabled'), fn (Builder $q) => $q->where('type', '!=', RewardType::FreeDelivery->value))
            ->where(fn (Builder $q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', today()))
            ->orderBy('sort')->orderBy('points')->orderBy('id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'reward_id');
    }

    public function name(?string $locale = null): string
    {
        return $this->tr('name', $locale);
    }

    public function text(?string $locale = null): ?string
    {
        $text = $this->tr('text', $locale);

        return filled($text) ? $text : null;
    }

    /** The discount in JOD, for screens (the value is kept in fils). */
    public function discountJod(): float
    {
        return round(((int) $this->discount_fils) / 1000, 3);
    }

    /** The reward's own picture (disk site_images, like the menu's), else the free item's. */
    public function imageUrl(): ?string
    {
        if (filled($this->image)) {
            return asset($this->image);
        }

        return $this->type === RewardType::FreeItem ? $this->product?->imageUrl() : null;
    }

    /** How many times this customer took this reward on orders that were not cancelled. */
    public function timesTakenBy(Customer $customer): int
    {
        return $this->orders()->where('customer_id', $customer->id)->where('status', '!=', OrderStatus::Cancelled)->count();
    }

    public function ended(): bool
    {
        return $this->ends_on !== null && $this->ends_on->lt(today());
    }
}
