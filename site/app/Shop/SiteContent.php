<?php

namespace App\Shop;

/**
 * The site's own texts the shop may change from the web admin and the app ("محتوى الموقع"): the top menu, the home
 * page, «نبذة عنا», the branches page and the foot of the site. Each text has an Arabic and an English value saved
 * as a shop setting (content.{group}.{field}.{locale}); an empty value means the site's own wording from lang/, so
 * nothing changes until the shop writes its own.
 */
final class SiteContent
{
    /** @var list<string> */
    public const LOCALES = ['ar', 'en'];

    /**
     * Each group's texts: field => [the lang key that is the default wording, the most characters].
     *
     * @var array<string, array<string, array{0: string, 1: int}>>
     */
    public const GROUPS = [
        'header' => [
            'nav_home' => ['shop.nav_home', 40],
            'nav_menu' => ['shop.nav_menu', 40],
            'nav_order_ways' => ['shop.nav_order_ways', 40],
            'nav_about' => ['shop.nav_about', 40],
            'nav_branches' => ['shop.nav_branches', 40],
            'nav_contact' => ['shop.nav_contact', 40],
        ],
        'home' => [
            'menu_h' => ['shop.menu_h', 80],
            'menu_teaser' => ['shop.menu_teaser', 240],
            'full_menu' => ['shop.full_menu', 40],
        ],
        'about' => [
            'title' => ['pages.about.title', 80],
            'headline' => ['shop.foot_line', 80],
            'kicker' => ['pages.about.kicker', 80],
            'intro' => ['pages.about.intro', 600],
            'menu_h' => ['pages.about.menu_h', 80],
            'menu_l' => ['pages.about.menu_l', 240],
            'cta' => ['pages.about.cta', 40],
            'ratings_h' => ['pages.about.ratings_h', 80],
        ],
        'branches' => [
            'title' => ['pages.branches.title', 80],
            'intro' => ['pages.branches.intro', 300],
        ],
        'footer' => [
            'line' => ['shop.foot_line', 80],
            'rights' => ['shop.rights', 120],
        ],
        // «الشروط والأحكام»: the whole terms and privacy texts (App\Shop\LegalText); the default is the automatic text.
        'legal' => [
            'terms' => ['legal.terms.title', 20000],
            'privacy' => ['legal.privacy.title', 20000],
            'refunds' => ['legal.refunds.title', 20000],
        ],
    ];

    /**
     * Switches that sit with the texts: the branches link in the top menu and the foot of the site, and the approved
     * ratings on «نبذة عنا».
     *
     * @var array<string, list<string>>
     */
    public const SWITCHES = [
        'header' => ['branches_link'],
        'about' => ['show_ratings'],
    ];

    /**
     * A text for the current language: the shop's own, or the site's wording when the shop left it empty.
     *
     * @param  array<string, string|int>  $replace
     */
    public static function text(string $group, string $field, array $replace = [], ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $saved = config("shop.content.{$group}.{$field}.{$locale}");

        return filled($saved) ? (string) $saved : __(self::GROUPS[$group][$field][0], $replace, $locale);
    }

    public static function on(string $group, string $switch): bool
    {
        return (bool) config("shop.content.{$group}.{$switch}", true);
    }

    /**
     * The settings keys of one group (under "shop."), texts first, then its switches.
     *
     * @return list<string>
     */
    public static function keys(string $group): array
    {
        $keys = [];
        foreach (self::SWITCHES[$group] ?? [] as $switch) {
            $keys[] = "content.{$group}.{$switch}";
        }
        foreach (array_keys(self::GROUPS[$group]) as $field) {
            foreach (self::LOCALES as $locale) {
                $keys[] = "content.{$group}.{$field}.{$locale}";
            }
        }

        return $keys;
    }

    /**
     * Every content key, for ShopSettings.
     *
     * @return list<string>
     */
    public static function allKeys(): array
    {
        return array_merge(...array_map(fn (string $group): array => self::keys($group), array_keys(self::GROUPS)));
    }

    /**
     * The site's own wording for each text key of a group, so the forms can show it as the example.
     *
     * @return array<string, string>
     */
    public static function defaults(string $group): array
    {
        $defaults = [];
        foreach (self::GROUPS[$group] as $field => [$langKey]) {
            foreach (self::LOCALES as $locale) {
                $defaults["content.{$group}.{$field}.{$locale}"] = $group === 'legal' ? LegalText::plain($field, $locale) : __($langKey, [], $locale);
            }
        }

        return $defaults;
    }

    /**
     * Validation rules for one group, as the web form and the API check it.
     *
     * @return array<string, list<string>>
     */
    public static function rules(string $group): array
    {
        $rules = [];
        foreach (self::SWITCHES[$group] ?? [] as $switch) {
            $rules["content.{$group}.{$switch}"] = ['required', 'boolean'];
        }
        foreach (self::GROUPS[$group] as $field => [, $max]) {
            foreach (self::LOCALES as $locale) {
                $rules["content.{$group}.{$field}.{$locale}"] = ['nullable', 'string', 'max:'.$max];
            }
        }

        return $rules;
    }

    /**
     * Empty texts are kept as empty strings (the site's wording); text is trimmed; switches are booleans.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public static function prepare(array $values): array
    {
        $defaults = [];
        foreach ($values as $key => $value) {
            if (! str_ends_with($key, '.ar') && ! str_ends_with($key, '.en')) {
                $values[$key] = (bool) $value;

                continue;
            }
            $values[$key] = trim((string) $value);
            $group = explode('.', $key)[1] ?? '';
            if ($group !== 'legal' && isset(self::GROUPS[$group])) {
                $defaults[$group] ??= self::defaults($group);
                // The boxes open filled with the site's wording: saved unchanged, it stays the site's own (empty).
                if ($values[$key] === trim((string) ($defaults[$group][$key] ?? ''))) {
                    $values[$key] = '';
                }
            }
        }

        return $values;
    }
}
