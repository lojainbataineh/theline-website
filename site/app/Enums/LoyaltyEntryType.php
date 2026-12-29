<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * One row of the points record (App\Models\LoyaltyEntry).
 *
 * - Earn: the points of a completed order (+).
 * - Reserve: a reward's points held when its order is saved (−).
 * - Spend: the order was completed and the reserved points are spent (0, the reserve row already took them).
 * - Release: the order was cancelled and the reserved or spent points come back (+).
 * - Reverse: a completed order was cancelled and its earned points are taken back (−).
 * - Adjust: a manual change by an owner with the loyalty permission, with a reason (+ or −).
 */
enum LoyaltyEntryType: string implements HasColor, HasLabel
{
    case Earn = 'earn';
    case Reserve = 'reserve';
    case Spend = 'spend';
    case Release = 'release';
    case Reverse = 'reverse';
    case Adjust = 'adjust';

    public function label(?string $locale = null): string
    {
        return __('loyalty.entry.'.$this->value, [], $locale);
    }

    public function getLabel(): string
    {
        return $this->label();
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Earn, self::Release => 'success',
            self::Reserve, self::Spend => 'warning',
            self::Reverse => 'danger',
            self::Adjust => 'info',
        };
    }
}
