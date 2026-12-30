<?php

namespace App\Shop;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * The shop's weekly working hours (protocol Step 10, item 10), in the shop's time zone (Asia/Amman).
 *
 * Each day is open or closed, from a time until a time; an end at or before the start runs past midnight into the
 * next day (09:00–02:00). Orders stop `shop.hours.stop_before_minutes` before closing. The schedule only closes the
 * shop: the team's pause (ShopStatus) still wins while it is on, and busy keeps working inside the hours.
 */
final class OpeningHours
{
    /** Day keys in Carbon's order (0 = Sunday). */
    public const DAYS = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'];

    /** The order the week is shown in (Saturday first, as in Jordan). */
    public const WEEK = ['sat', 'sun', 'mon', 'tue', 'wed', 'thu', 'fri'];

    /**
     * The saved schedule, one entry per day key: {open, from, until}. A missing day counts as closed.
     *
     * @return array<string, array{open: bool, from: string, until: string}>
     */
    public static function schedule(): array
    {
        $saved = collect((array) config('shop.hours.days', []))->keyBy('day');

        return collect(self::DAYS)->mapWithKeys(fn (string $day): array => [$day => [
            'open' => (bool) ($saved[$day]['open'] ?? false),
            'from' => self::time($saved[$day]['from'] ?? '09:00'),
            'until' => self::time($saved[$day]['until'] ?? '02:00'),
        ]])->all();
    }

    public static function stopBeforeMinutes(): int
    {
        return max(0, (int) config('shop.hours.stop_before_minutes', 0));
    }

    /**
     * The window that starts on [$date]'s day, or null when that day is closed.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}|null
     */
    public static function windowOn(CarbonInterface $date): ?array
    {
        $local = self::local($date)->startOfDay();
        $day = self::schedule()[self::DAYS[$local->dayOfWeek]];

        if (! $day['open']) {
            return null;
        }

        [$fh, $fm] = array_map('intval', explode(':', $day['from']));
        [$uh, $um] = array_map('intval', explode(':', $day['until']));
        $start = $local->setTime($fh, $fm);
        $end = $local->setTime($uh, $um);

        if ($end->lessThanOrEqualTo($start)) {
            $end = $end->addDay();
        }

        return [$start, $end];
    }

    /**
     * The window [$at] falls in (today's, or yesterday's running past midnight), or null when the shop is closed.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}|null
     */
    public static function currentWindow(?CarbonInterface $at = null): ?array
    {
        $at = self::local($at ?? now());

        foreach ([$at->subDay(), $at] as $day) {
            $window = self::windowOn($day);
            if ($window && $at->greaterThanOrEqualTo($window[0]) && $at->lessThan($window[1])) {
                return $window;
            }
        }

        return null;
    }

    /** Inside the hours (the doors are open). */
    public static function isOpen(?CarbonInterface $at = null): bool
    {
        return self::currentWindow($at) !== null;
    }

    /** Inside the hours and before "stop orders N minutes before closing". */
    public static function takesOrders(?CarbonInterface $at = null): bool
    {
        $at = self::local($at ?? now());
        $window = self::currentWindow($at);

        return $window !== null && $at->lessThan($window[1]->subMinutes(self::stopBeforeMinutes()));
    }

    /** When the current window closes; null while closed. */
    public static function closesAt(?CarbonInterface $at = null): ?CarbonImmutable
    {
        return self::currentWindow($at)[1] ?? null;
    }

    /**
     * The next time orders open: the start of the next window, or null when every day is closed.
     */
    public static function opensAt(?CarbonInterface $at = null): ?CarbonImmutable
    {
        $at = self::local($at ?? now());

        for ($i = 0; $i <= 7; $i++) {
            $window = self::windowOn($at->addDays($i));
            if ($window && $window[0]->greaterThan($at)) {
                return $window[0];
            }
        }

        return null;
    }

    /**
     * "بنفتح اليوم الساعة 9:00 ص" / "بكرا" / the day name, or "مسكّر حالياً" when no day is open.
     */
    public static function opensLabel(?CarbonInterface $at = null, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $at = self::local($at ?? now());
        $opens = self::opensAt($at);

        if ($opens === null) {
            return __('hours.closed_for_now', [], $locale);
        }

        $time = OrderTimes::clock($opens, $locale);
        $days = (int) $at->startOfDay()->diffInDays($opens->startOfDay());

        return match (true) {
            $days === 0 => __('hours.opens_today', ['t' => $time], $locale),
            $days === 1 => __('hours.opens_tomorrow', ['t' => $time], $locale),
            default => __('hours.opens_on', ['d' => __('hours.days.'.self::DAYS[$opens->dayOfWeek], [], $locale), 't' => $time], $locale),
        };
    }

    /** "09:00", from "9:00" or "09:00:00". */
    public static function time(mixed $value): string
    {
        if (! is_string($value) || ! preg_match('/^(\d{1,2}):(\d{2})/', $value, $m) || (int) $m[1] > 23 || (int) $m[2] > 59) {
            return '00:00';
        }

        return sprintf('%02d:%02d', (int) $m[1], (int) $m[2]);
    }

    private static function local(CarbonInterface $time): CarbonImmutable
    {
        return CarbonImmutable::instance($time)->setTimezone(config('app.timezone'));
    }
}
