<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory, HasTranslations;

    protected $fillable = ['id', 'slug', 'name_ar', 'name_en', 'sort', 'home_sort', 'image', 'image_tab', 'visible'];

    protected function casts(): array
    {
        return [
            'visible' => 'boolean',
            'sort' => 'integer',
            'home_sort' => 'integer',
        ];
    }

    /**
     * The items that show in this category's menu section.
     *
     * @return HasMany<Product, $this>
     */
    public function sectionProducts(): HasMany
    {
        return $this->hasMany(Product::class)->orderBy('sort')->orderBy('id');
    }

    /**
     * Every product linked to this category (a product can be in several).
     *
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class)->withPivot('sort')->orderByPivot('sort');
    }

    /**
     * Visible categories in the platform's menu order.
     */
    #[Scope]
    protected function onMenu(Builder $query): void
    {
        $query->where('visible', true)->orderBy('sort')->orderBy('id');
    }
}
