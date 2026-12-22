<?php

namespace App\Shop;

/**
 * Item counts on the menu, worded as on the platform ("10 منتجات", "منتج واحد غير متوفر حالياً") with Arabic
 * number agreement. The section count covers orderable items only; unavailable ones are counted in their own line.
 * The same rules run in resources/js/menu.js.
 */
class MenuText
{
    public static function count(int $n): string
    {
        if (app()->getLocale() !== 'ar') {
            return $n.' '.($n === 1 ? 'item' : 'items');
        }

        return match (true) {
            $n === 1 => 'منتج واحد',
            $n === 2 => 'منتجان',
            $n <= 10 => $n.' منتجات',
            default => $n.' منتجاً',
        };
    }

    public static function unavailable(int $n): string
    {
        if (app()->getLocale() !== 'ar') {
            return $n.' '.($n === 1 ? 'item' : 'items').' not available right now';
        }

        return match (true) {
            $n === 1 => 'منتج واحد غير متوفر حالياً',
            $n === 2 => 'منتجان غير متوفرين حالياً',
            $n <= 10 => $n.' منتجات غير متوفرة حالياً',
            default => $n.' منتجاً غير متوفر حالياً',
        };
    }
}
