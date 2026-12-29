<?php

namespace App\Shop;

use App\Enums\PaymentMethod;

/**
 * The privacy policy and terms from lang/{locale}/legal.php, as the site shows them now: an item or section with
 * 'when' is kept only while that feature is on, and :placeholders take the shop's settings, so the pages always
 * describe what the site really does. The shop may write its own text in the admin («الشروط والأحكام»): it is
 * saved as plain text (content.legal.{page}.{locale}: "## title {#id}" starts a section, "- " a list item, other
 * lines are paragraphs) and shown instead; an empty value keeps the text above.
 */
final class LegalText
{
    /**
     * @return array{title: string, intro: string, sections: list<array<string, mixed>>}
     */
    public static function page(string $page): array
    {
        $own = config('shop.content.legal.'.$page.'.'.app()->getLocale());

        return filled($own) ? self::fromPlain($page, (string) $own) : self::automatic($page);
    }

    /**
     * The automatic text as the plain format the admin edits, in [locale].
     */
    public static function plain(string $page, ?string $locale = null): string
    {
        $previous = app()->getLocale();
        app()->setLocale($locale ?? $previous);

        try {
            $text = self::automatic($page);
        } finally {
            app()->setLocale($previous);
        }

        $lines = [$text['intro']];
        foreach ($text['sections'] as $section) {
            $lines[] = '';
            $lines[] = '## '.$section['title'].' {#'.$section['id'].'}';
            if (isset($section['text'])) {
                $lines[] = $section['text'];
            }
            foreach ($section['items'] as $item) {
                $lines[] = '- '.($item['lead'] ? $item['lead'].' ' : '').$item['text'];
            }
            if (isset($section['note'])) {
                $lines[] = $section['note'];
            }
        }

        return implode("\n", $lines);
    }

    /**
     * Whether [text] is the automatic text (spaces and line ends aside), so an untouched box stays automatic.
     */
    public static function isAutomatic(string $page, string $locale, ?string $text): bool
    {
        $squash = fn (string $value): string => trim((string) preg_replace('/\s+/u', ' ', $value));

        return blank($text) || $squash($text) === $squash(self::plain($page, $locale));
    }

    /**
     * The shop's own text back into sections. A section keeps the marks of the automatic section with the same id
     * (the highlighted returns section, its contact lines and link).
     *
     * @return array{title: string, intro: string, sections: list<array<string, mixed>>}
     */
    public static function fromPlain(string $page, string $plain): array
    {
        $marks = collect(__('legal.'.$page.'.sections'))->keyBy('id');
        $intro = [];
        $sections = [];

        foreach (preg_split('/\R/u', trim($plain)) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (preg_match('/^##\s*(.+?)(?:\s*\{#([a-z0-9_-]+)\})?$/u', $line, $m)) {
                $id = $m[2] ?? 's'.(count($sections) + 1);
                $mark = $marks->get($id, []);
                $sections[] = array_filter([
                    'id' => $id,
                    'title' => $m[1],
                    'highlight' => $mark['highlight'] ?? null,
                    'contact' => $mark['contact'] ?? null,
                    'link' => $mark['link'] ?? null,
                ], fn ($value): bool => $value !== null) + ['items' => [], 'paras' => []];

                continue;
            }
            if ($sections === []) {
                $intro[] = $line;
            } elseif (str_starts_with($line, '- ')) {
                $sections[array_key_last($sections)]['items'][] = ['lead' => null, 'text' => trim(substr($line, 2))];
            } else {
                $sections[array_key_last($sections)]['paras'][] = $line;
            }
        }

        foreach ($sections as &$section) {
            if ($section['paras'] !== []) {
                $section['text'] = implode("\n", $section['paras']);
            }
            unset($section['paras']);
        }

        return ['title' => __('legal.'.$page.'.title'), 'intro' => implode("\n", $intro), 'sections' => $sections];
    }

    /**
     * @return array{title: string, intro: string, sections: list<array<string, mixed>>}
     */
    private static function automatic(string $page): array
    {
        $text = __('legal.'.$page);
        $on = self::features();
        $values = self::values();
        $fill = fn (string $value): string => strtr($value, $values);
        $shown = fn (array $entry): bool => ! isset($entry['when']) || ($on[$entry['when']] ?? false);

        $sections = [];
        foreach ($text['sections'] as $section) {
            if (! $shown($section)) {
                continue;
            }
            foreach (['title', 'text', 'note'] as $key) {
                if (isset($section[$key])) {
                    $section[$key] = $fill($section[$key]);
                }
            }
            $section['items'] = array_values(array_map(
                fn (array $item): array => ['lead' => isset($item['lead']) ? $fill($item['lead']) : null, 'text' => $fill($item['text'])],
                array_filter($section['items'] ?? [], $shown),
            ));
            $sections[] = $section;
        }

        return ['title' => $text['title'], 'intro' => $fill($text['intro']), 'sections' => $sections];
    }

    /**
     * @return array<string, bool>
     */
    public static function features(): array
    {
        $delivery = (bool) config('shop.delivery.enabled');

        return [
            'delivery' => $delivery,
            'no_delivery' => ! $delivery,
            'pickup' => (bool) config('shop.pickup.enabled'),
            'cliq' => PaymentMethod::Cliq->isEnabled(),
            'loyalty' => (bool) config('shop.loyalty.enabled'),
            'person_fee' => (float) config('shop.sales_units.per_person_fee') > 0,
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function values(): array
    {
        $locale = app()->getLocale();
        $methods = array_values(array_filter(PaymentMethod::cases(), fn (PaymentMethod $method): bool => $method->isEnabled()));
        $payments = $methods === [PaymentMethod::Cash]
            ? __('legal.payments.cash_only')
            : __('legal.payments.list', ['methods' => implode('، ', array_map(fn (PaymentMethod $method): string => $method->label(), $methods))]);

        return [
            ':address' => config('shop.contact.address.'.$locale).($locale === 'ar' ? '، الأردن' : ', Jordan'),
            ':fee' => number_format((float) config('shop.sales_units.per_person_fee'), 2),
            ':minutes' => (string) config('shop.sales_units.session_minutes'),
            ':order_years' => (string) config('shop.legal.keep_orders_years'),
            ':payments' => $payments,
        ];
    }
}
