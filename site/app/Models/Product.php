<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, HasTranslations;

    protected $fillable = [
        'id', 'sku', 'slug', 'category_id', 'name_ar', 'name_en', 'description_ar', 'description_en',
        'price', 'sale_price', 'sale_starts_at', 'sale_ends_at', 'cost_price', 'prep_time_min', 'calories', 'allergens', 'allergy_note_ar', 'allergy_note_en', 'image', 'available', 'listed_on_menu', 'stock_qty', 'sort',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'sale_starts_at' => 'datetime',
            'sale_ends_at' => 'datetime',
            'cost_price' => 'decimal:2',
            'prep_time_min' => 'integer',
            'calories' => 'integer',
            'allergens' => 'array',
            'available' => 'boolean',
            'listed_on_menu' => 'boolean',
            'stock_qty' => 'integer',
            'sort' => 'integer',
        ];
    }

    /**
     * The menu section the item shows in.
     *
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsToMany<Category, $this>
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class)->withPivot('sort');
    }

    /**
     * @return HasMany<OptionGroup, $this>
     */
    public function optionGroups(): HasMany
    {
        return $this->hasMany(OptionGroup::class)->orderBy('sort')->orderBy('id');
    }

    /**
     * Items that appear on /menu at all (available or shown as unavailable).
     */
    #[Scope]
    protected function onMenu(Builder $query): void
    {
        $query->where('listed_on_menu', true);
    }

    /**
     * Orderable right now. An available item that is not on the menu (#1 Latte) can still be ordered from its old
     * link, as on the platform (BRIEF 7.1).
     */
    /**
     * The allergy note in the given language, or the other language's when that one is empty; '' when both are.
     */
    public function allergyNote(?string $locale = null): string
    {
        $en = ($locale ?? app()->getLocale()) === 'en';
        $first = trim((string) ($en ? $this->allergy_note_en : $this->allergy_note_ar));

        return $first !== '' ? $first : trim((string) ($en ? $this->allergy_note_ar : $this->allergy_note_en));
    }

    public function isOrderable(): bool
    {
        return (bool) $this->available;
    }

    /**
     * How many more the cart may hold, from the platform's stock counter (null = no limit).
     */
    public function stockLimit(): ?int
    {
        return $this->stock_qty === null ? null : max(0, (int) $this->stock_qty);
    }

    /**
     * The price a customer pays for one plain item (the sale price when one is set).
     */
    /**
     * The offer runs now: a sale price below the price, inside its optional start and end (FEATURE-REVIEW item 11).
     * Every price on the site comes from here and unitPrice(), never from sale_price directly.
     */
    public function onOffer(): bool
    {
        if ($this->sale_price === null || (float) $this->sale_price >= (float) $this->price) {
            return false;
        }

        $now = now();

        return ($this->sale_starts_at === null || $this->sale_starts_at->lte($now))
            && ($this->sale_ends_at === null || $this->sale_ends_at->gt($now));
    }

    /** What the customer pays for one, before options: the offer price while it runs. */
    public function unitPrice(): float
    {
        return (float) ($this->onOffer() ? $this->sale_price : $this->price);
    }

    /** The price without the offer, struck through while an offer runs. */
    public function listPrice(): float
    {
        return (float) $this->price;
    }

    public function imageUrl(): string
    {
        return asset($this->image ?: 'images/logo-wordmark-512.png');
    }
}
