<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Database\Factories\OptionValueFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OptionValue extends Model
{
    /** @use HasFactory<OptionValueFactory> */
    use HasFactory, HasTranslations;

    protected $fillable = ['id', 'option_group_id', 'name_ar', 'name_en', 'price', 'sort'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'sort' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<OptionGroup, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(OptionGroup::class, 'option_group_id');
    }
}
