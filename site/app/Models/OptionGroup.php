<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Database\Factories\OptionGroupFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OptionGroup extends Model
{
    /** @use HasFactory<OptionGroupFactory> */
    use HasFactory, HasTranslations;

    public const TYPE_SINGLE = 'radio';

    public const TYPE_MULTIPLE = 'checkbox';

    protected $fillable = ['id', 'product_id', 'name_ar', 'name_en', 'type', 'required', 'sort'];

    protected function casts(): array
    {
        return [
            'required' => 'boolean',
            'sort' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return HasMany<OptionValue, $this>
     */
    public function values(): HasMany
    {
        return $this->hasMany(OptionValue::class)->orderBy('sort')->orderBy('id');
    }

    public function isSingleChoice(): bool
    {
        return $this->type !== self::TYPE_MULTIPLE;
    }
}
