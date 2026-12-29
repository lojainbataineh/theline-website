<?php

namespace App\Shop\Loyalty;

/**
 * Money in whole fils (1 JOD = 1000 fils), so points are counted without floating-point errors: 12.50 JOD is
 * 12500 fils, and 12500 / 5000 is exactly 2 full steps.
 */
final class Fils
{
    public static function of(float|int|string|null $jod): int
    {
        return (int) round(((float) $jod) * 1000);
    }

    public static function toJod(int $fils): float
    {
        return round($fils / 1000, 3);
    }
}
