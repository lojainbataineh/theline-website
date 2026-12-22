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
}
