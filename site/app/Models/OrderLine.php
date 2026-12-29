<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Database\Factories\OrderLineFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderLine extends Model
{
    /** @use HasFactory<OrderLineFactory> */
    use HasFactory, HasTranslations;

    protected $fillable = ['order_id', 'product_id', 'name_ar', 'name_en', 'unit_price', 'list_price', 'reward', 'qty', 'options', 'note', 'total'];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'list_price' => 'decimal:2',
            'reward' => 'boolean',
            'qty' => 'integer',
            'options' => 'array',
            'total' => 'decimal:2',
        ];
    }

    /**
     * The chosen options in one line, for example "كراميل · سكر خفيف".
     */
    public function optionsText(?string $locale = null): string
    {
        $key = ($locale ?? app()->getLocale()) === 'en' ? 'name_en' : 'name_ar';

        return collect($this->options)->map(fn (array $option): string => $option[$key] ?: $option['name_ar'])->implode(' · ');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
