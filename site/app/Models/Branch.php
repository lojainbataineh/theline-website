<?php

namespace App\Models;

use Database\Factories\BranchFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One of the shop's branches («فروعنا»): name, address, hours, phone, map pin and picture, in the shop's order.
 * Switched-off branches stay in the admin and leave the site.
 */
class Branch extends Model
{
    /** @use HasFactory<BranchFactory> */
    use HasFactory;

    protected $fillable = [
        'name_ar', 'name_en', 'address_ar', 'address_en', 'hours_ar', 'hours_en', 'phone', 'lat', 'lng', 'image', 'sort', 'active',
    ];

    protected function casts(): array
    {
        return [
            'lat' => 'float',
            'lng' => 'float',
            'sort' => 'integer',
            'active' => 'boolean',
        ];
    }

    /**
     * The fields' limits, as the web form and the API check them.
     *
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'name_ar' => ['required', 'string', 'max:120'],
            'name_en' => ['nullable', 'string', 'max:120'],
            'address_ar' => ['required', 'string', 'max:200'],
            'address_en' => ['nullable', 'string', 'max:200'],
            'hours_ar' => ['nullable', 'string', 'max:120'],
            'hours_en' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+ ]+$/'],
            'lat' => ['nullable', 'required_with:lng', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'required_with:lat', 'numeric', 'between:-180,180'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'active' => ['boolean'],
        ];
    }

    /** @param Builder<Branch> $query */
    public function scopeOnSite(Builder $query): void
    {
        $query->where('active', true)->orderBy('sort')->orderBy('id');
    }

    /** A field in the current language, the Arabic one when the English is empty. */
    public function tr(string $field, ?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();
        $value = $this->{$field.'_'.$locale};

        return filled($value) ? $value : $this->{$field.'_ar'};
    }

    public function mapUrl(): ?string
    {
        return $this->lat !== null && $this->lng !== null
            ? 'https://www.google.com/maps/search/?api=1&query='.$this->lat.','.$this->lng
            : null;
    }

    public function imageUrl(): ?string
    {
        return filled($this->image) ? asset($this->image) : null;
    }
}
