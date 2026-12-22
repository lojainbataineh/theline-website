<?php

namespace App\Shop;

/**
 * Prices as the platform shows them: two decimals and the currency after the number ("3.00 د.أ" / "3.00 JOD").
 */
class Money
{
    public static function round(float $amount): float
    {
        return round($amount + 0.0, 2);
    }

    public static function format(float $amount, ?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();

        return number_format(self::round($amount), 2, '.', '').' '.($locale === 'en' ? 'JOD' : 'د.أ');
    }
}
