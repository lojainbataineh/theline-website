<?php

namespace App\Shop;

/**
 * Home-delivery fee by driving distance: the band's price is a flat fee for the whole band (platform's
 * "fixed fee for band"). The shop has no bands today (source/admin-audit.md), so every distance is blocked.
 * A distance on a boundary belongs to the lower band (1.5 km pays the 0–1.5 band). Past the last band delivery is blocked.
 */
class DeliveryPricing
{
    /**
     * @return list<array{from: float, to: float, fee: float}>
     */
    public function bands(): array
    {
        return array_map(fn (array $band): array => [
            'from' => (float) $band['from'],
            'to' => (float) $band['to'],
            'fee' => (float) $band['fee'],
        ], config('shop.delivery.bands'));
    }

    /**
     * The fee for a distance in km, or null when the address is outside the delivery area.
     */
    public function feeFor(float $km): ?float
    {
        if ($km < 0) {
            return null;
        }

        foreach ($this->bands() as $band) {
            if (($km > $band['from'] || ($band['from'] == 0.0 && $km >= 0)) && $km <= $band['to']) {
                return $band['fee'];
            }
        }

        return null;
    }

    public function isDeliverable(float $km): bool
    {
        return $this->feeFor($km) !== null;
    }

    public function hasBands(): bool
    {
        return $this->bands() !== [];
    }

    public function maxDistance(): ?float
    {
        return $this->hasBands() ? max(array_column($this->bands(), 'to')) : null;
    }

    public function lowestFee(): ?float
    {
        return $this->hasBands() ? min(array_column($this->bands(), 'fee')) : null;
    }

    /**
     * The smallest items' total (after offers, before the delivery fee and any reward or points discount) a delivery
     * order needs, in JOD. 0.0 when the shop set none. Pickup, table and street orders never have a minimum.
     */
    public function minimumOrder(): float
    {
        return max(0.0, round((float) config('shop.delivery.min_order'), 2));
    }

    /**
     * How much is missing to reach the minimum for delivery, in JOD: 0.0 at or above it.
     */
    public function shortOfMinimum(float $subtotal): float
    {
        return max(0.0, round($this->minimumOrder() - $subtotal, 2));
    }

    /**
     * The distances no band covers before the last band ends: a first band that does not start at 0, and any gap
     * between two bands. Past the last band delivery is closed on purpose, so that is not a gap.
     *
     * @param  array<int, array{from: mixed, to: mixed}>  $bands
     * @return list<array{from: float, to: float}>
     */
    public static function gaps(array $bands): array
    {
        $bands = collect($bands)->map(fn (array $band): array => ['from' => (float) $band['from'], 'to' => (float) $band['to']])->sortBy('from')->values();
        $gaps = [];
        $covered = 0.0;

        foreach ($bands as $band) {
            if ($band['from'] > $covered) {
                $gaps[] = ['from' => $covered, 'to' => $band['from']];
            }
            $covered = max($covered, $band['to']);
        }

        return $gaps;
    }

    /**
     * The gaps as warnings for the owner, in the current language.
     *
     * @param  array<int, array{from: mixed, to: mixed}>  $bands
     * @return list<string>
     */
    public static function gapWarnings(array $bands): array
    {
        $km = fn (float $value): string => rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');

        return array_map(fn (array $gap): string => __('admin.settings.bands_gap', ['from' => $km($gap['from']), 'to' => $km($gap['to'])]), self::gaps($bands));
    }
}
