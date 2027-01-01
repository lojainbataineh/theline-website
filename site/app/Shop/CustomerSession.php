<?php

namespace App\Shop;

use App\Models\Customer;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The customer of this browser. Every order is placed by one: name and phone, and the profile is made on first use.
 *
 * There is no WhatsApp code, so a phone number proves nothing. A profile therefore belongs to the device: a random
 * token in a long-lived cookie, of which the database keeps only the hash. The phone is written on the device's own
 * profile and on its orders; it never finds, shows or changes another customer's profile, orders or points.
 */
final class CustomerSession
{
    public const DEVICE_COOKIE = 'tl_device';

    private const DEVICE_MINUTES = 60 * 24 * 365;

    private const SESSION_KEY = 'customer_id';

    public static function current(): ?Customer
    {
        $id = session(self::SESSION_KEY);

        return ($id ? Customer::find($id) : null) ?? self::deviceProfile();
    }

    /**
     * Puts the name and phone on this device's own profile, made on its first use.
     */
    public static function signIn(string $name, string $phone): Customer
    {
        self::limit('profile', $phone);

        $customer = self::current() ?? new Customer;
        $customer->fill(['name' => $name, 'phone' => $phone]);

        if ($customer->device_hash === null || ! self::deviceProfile()?->is($customer)) {
            $token = Str::random(64);
            $customer->device_hash = self::hash($token);
            Cookie::queue(Cookie::make(self::DEVICE_COOKIE, $token, self::DEVICE_MINUTES, secure: app()->isProduction() || config('session.secure'), httpOnly: true, sameSite: 'lax'));
        }

        $customer->save();

        // A new session id, but the open page's form token stays good for the next step
        session()->migrate(true);
        session([self::SESSION_KEY => $customer->id]);

        return $customer;
    }

    /**
     * Stops floods of profiles and prank orders: per device, per internet address and per phone (config shop.limits).
     */
    public static function limit(string $action, string $phone): void
    {
        $ip = (string) request()->ip();
        $who = [
            'device' => self::current()->id ?? session()->getId(),
            'ip' => $ip,
            // A phone is counted together with the address, otherwise a stranger could lock its owner out
            'phone' => "{$ip}|{$phone}",
        ];

        foreach ($who as $kind => $value) {
            [$most, $minutes] = config("shop.limits.{$action}.{$kind}");

            if (RateLimiter::hit("customer-{$action}:{$kind}:{$value}", $minutes * 60) > $most) {
                throw ValidationException::withMessages([$action === 'order' ? 'closed' : 'phone' => __('checkout.slow_down')]);
            }
        }
    }

    public static function forget(): void
    {
        session()->forget(self::SESSION_KEY);
        Cookie::queue(Cookie::forget(self::DEVICE_COOKIE));
    }

    private static function deviceProfile(): ?Customer
    {
        $token = request()->cookie(self::DEVICE_COOKIE);

        return is_string($token) && strlen($token) === 64 ? Customer::where('device_hash', self::hash($token))->first() : null;
    }

    private static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
