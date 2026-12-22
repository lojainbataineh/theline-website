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
        'price', 'sale_price', 'cost_price', 'prep_time_min', 'image', 'available', 'listed_on_menu', 'stock_qty', 'sort',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'prep_time_min' => 'integer',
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
    public function unitPrice(): float
    {
        return (float) ($this->sale_price ?? $this->price);
    }

    public function imageUrl(): string
    {
        return asset($this->image ?: 'images/logo-wordmark-512.png');
    }
}
