<?php

namespace App\Shop;

use Illuminate\Database\QueryException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Shop settings the team changes: the shop status (ShopStatus) from the live orders screen, the app and the web admin, and the
 * settings pages of the web admin. config/shop.php holds the shop's values as set on Baianati Platform
 * (source/admin-audit.md); a value saved here is laid over its config key when the app boots, so the storefront
 * keeps reading config('shop.…').
 */
final class ShopSettings
{
    private const CACHE_KEY = 'shop_settings';

    /**
     * Config keys (under "shop.") that the web admin may change.
     */
    public const EDITABLE = [
        'payments.cash.enabled',
        'payments.visa_on_delivery.enabled',
        'payments.cliq.enabled',
        'payments.cliq.alias',
        'payments.cliq.account_name',
        'delivery.enabled',
        'delivery.bands',
        'delivery.min_order',
        'delivery.origin.lat',
        'delivery.origin.lng',
        'delivery.origin.address',
        'contact.map.lat',
        'contact.map.lng',
        'pickup.enabled',
        'hours.days',
        'hours.stop_before_minutes',
        'times.item_minutes',
        'times.minutes_per_km',
        'times.handover_minutes',
        'sales_units.call_waiter',
        'sales_units.per_person_fee',
        'sales_units.order_popup.title.ar',
        'sales_units.order_popup.title.en',
        'sales_units.order_popup.text.ar',
        'sales_units.order_popup.text.en',
        'sales_units.per_person_note.ar',
        'sales_units.per_person_note.en',
        'contact.phone',
        'contact.whatsapp',
        'contact.email',
        'contact.instagram',
        'contact.facebook',
        'contact.address.ar',
        'contact.address.en',
        'contact.hours.ar',
        'contact.hours.en',
        'loyalty.enabled',
        'loyalty.earn.amount',
        'loyalty.earn.points',
        'loyalty.include_delivery',
        'loyalty.rewards_enabled',
        'loyalty.redeem.enabled',
        'loyalty.redeem.mode',
        'loyalty.redeem.value.points',
        'loyalty.redeem.value.jod',
        'loyalty.redeem.steps',
        'loyalty.redeem.min_points',
        'loyalty.redeem.max_share',
        'legal.terms_version',
    ];

    /**
     * Every key the admin may change: EDITABLE and the site's texts (SiteContent).
     *
     * @return list<string>
     */
    public static function editable(): array
    {
        return array_merge(self::EDITABLE, SiteContent::allKeys());
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return array_key_exists($key, $saved = self::saved()) ? $saved[$key] : $default;
    }

    public static function set(string $key, mixed $value): void
    {
        self::setMany([$key => $value]);
    }

    /**
     * Save several settings at once. Editable config keys also change config('shop.…') for the rest of the request.
     *
     * @param  array<string, mixed>  $values
     */
    public static function setMany(array $values): void
    {
        if (array_key_exists('contact.whatsapp', $values)) {
            $values['contact.whatsapp'] = WhatsApp::normalize($values['contact.whatsapp']);
        }

        $editable = self::editable();

        foreach ($values as $key => $value) {
            if ($key !== ShopStatus::SETTING && ! in_array($key, $editable, true)) {
                throw new InvalidArgumentException("Unknown shop setting [{$key}].");
            }
        }

        DB::transaction(function () use ($values): void {
            foreach ($values as $key => $value) {
                DB::table('shop_settings')->updateOrInsert(
                    ['key' => $key],
                    ['value' => json_encode($value, JSON_UNESCAPED_UNICODE), 'updated_at' => now(), 'created_at' => now()],
                );
            }
        });

        Cache::forget(self::CACHE_KEY);

        foreach ($values as $key => $value) {
            if (in_array($key, $editable, true)) {
                config()->set('shop.'.$key, $value);
            }
        }
    }

    /**
     * Lay the saved admin values over config('shop'). Called once at boot.
     */
    public static function apply(): void
    {
        try {
            $saved = self::saved();
        } catch (QueryException) {
            // Before the first migration there is nothing to apply.
            return;
        }

        foreach (Arr::only($saved, self::editable()) as $key => $value) {
            config()->set('shop.'.$key, $key === 'contact.whatsapp' ? WhatsApp::normalize($value) : $value);
        }
    }

    /**
     * The current values of the editable settings, saved or from config/shop.php.
     *
     * @return array<string, mixed>
     */
    public static function current(): array
    {
        return collect(self::editable())->mapWithKeys(fn (string $key): array => [$key => config('shop.'.$key)])->all();
    }

    /**
     * Whether the site takes orders now: open or busy, not paused (ShopStatus).
     */
    public static function receivingOrders(): bool
    {
        return ShopStatus::current()->acceptsOrders();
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
