<?php

namespace App\Shop;

/**
 * The fixed list of allergens a product may carry (protocol Step 10, item 33), in the order they are shown.
 */
final class Allergens
{
    public const ALL = ['milk', 'eggs', 'nuts', 'peanuts', 'gluten', 'soy', 'sesame', 'fish', 'shellfish', 'mustard'];

    /**
     * Known keys only, in the list's order, without repeats.
     *
     * @param  iterable<mixed>|null  $keys
     * @return list<string>
     */
    public static function clean(?iterable $keys): array
    {
        $given = collect($keys ?? [])->map(fn ($key): string => (string) $key)->all();

        return array_values(array_filter(self::ALL, fn (string $key): bool => in_array($key, $given, true)));
    }

    /**
     * The allergens' names in the given language.
     *
     * @param  iterable<mixed>|null  $keys
     * @return list<string>
     */
    public static function labels(?iterable $keys, ?string $locale = null): array
    {
        return array_map(fn (string $key): string => __('shop.allergens.'.$key, [], $locale), self::clean($keys));
    }

    /** @return array<string, string> key => name, for the admin's checkboxes */
    public static function options(): array
    {
        return collect(self::ALL)->mapWithKeys(fn (string $key): array => [$key => __('shop.allergens.'.$key)])->all();
    }
}
