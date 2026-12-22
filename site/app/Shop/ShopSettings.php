<?php

namespace App\Shop;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Shop settings the team changes while working. Step 6 has one: the "receiving orders" switch on the live orders
 * screen, which closes ordering on the site. The web admin's settings pages build on this store later.
 */
final class ShopSettings
{
    public const RECEIVING_ORDERS = 'receiving_orders';

    private const KNOWN = [self::RECEIVING_ORDERS];

    private const CACHE_KEY = 'shop_settings';

    public static function get(string $key, mixed $default = null): mixed
    {
        return array_key_exists($key, $saved = self::saved()) ? $saved[$key] : $default;
    }

    public static function set(string $key, mixed $value): void
    {
        if (! in_array($key, self::KNOWN, true)) {
            throw new InvalidArgumentException("Unknown shop setting [{$key}].");
        }

        DB::table('shop_settings')->updateOrInsert(
            ['key' => $key],
            ['value' => json_encode($value, JSON_UNESCAPED_UNICODE), 'updated_at' => now(), 'created_at' => now()],
        );

        Cache::forget(self::CACHE_KEY);
    }

    public static function receivingOrders(): bool
    {
        return (bool) self::get(self::RECEIVING_ORDERS, true);
    }

    /**
     * @return array<string, mixed>
     */
    private static function saved(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn (): array => DB::table('shop_settings')->pluck('value', 'key')
            ->map(fn (string $value): mixed => json_decode($value, true))
            ->all());
    }
}
