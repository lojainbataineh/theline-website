<?php

namespace App\Shop;

use App\Models\Category;
use Illuminate\Validation\Rule;

/**
 * The one set of category rules: the web admin's category form (Filament) and the dashboard app's API
 * (/api/v1/categories) both validate with these, so names, links and limits cannot drift apart.
 */
class CategoryRules
{
    /** Uploads go here on the site_images disk, as the web admin's uploads do. */
    public const IMAGE_DIRECTORY = 'images/uploads/categories';

    /** The two pictures: the menu section image and the small tab icon, with their size limit (KB) and width (px). */
    public const IMAGES = [
        'image' => ['max_kb' => 4096, 'width' => 640],
        'image_tab' => ['max_kb' => 2048, 'width' => 160],
    ];

    public const MAX_SORT = 65535;

    /**
     * Validation for each field. [$category] is the one being edited (its own names and link are not "taken").
     * [$partial] makes every field optional, for a change of only some fields.
     *
     * @return array<string, list<mixed>>
     */
    public static function rules(?Category $category = null, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return [
            'name_ar' => [$required, 'string', 'max:255', Rule::unique('categories', 'name_ar')->ignore($category)],
            'name_en' => [$required, 'string', 'max:255', Rule::unique('categories', 'name_en')->ignore($category)],
            'slug' => [$required, 'string', 'max:255', 'alpha_dash', Rule::unique('categories', 'slug')->ignore($category)],
            'visible' => ['sometimes', 'boolean'],
            'sort' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:'.self::MAX_SORT],
            'home_sort' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:'.self::MAX_SORT],
        ];
    }

    /**
     * The clear Arabic (or English) messages for a name that another category already has.
     *
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'name_ar.unique' => __('admin.category.name_ar_taken'),
            'name_en.unique' => __('admin.category.name_en_taken'),
        ];
    }

    /**
     * Rules for one uploaded picture ('image' or 'image_tab').
     *
     * @return list<string>
     */
    public static function imageRules(string $slot): array
    {
        return ['required', 'image', 'max:'.self::IMAGES[$slot]['max_kb']];
    }

    /**
     * A new category goes last on the menu unless another place is chosen.
     */
    public static function nextSort(): int
    {
        return min((int) Category::query()->max('sort') + 1, self::MAX_SORT);
    }
}
