<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Sales units on Baianati Platform for The Line: the shop's tables, and street (car) units, which the platform
 * supports but the shop has not set up (source/admin-audit.md).
 */
enum SalesUnitKind: string implements HasLabel
{
    case Table = 'table';
    case Street = 'street';

    /**
     * The unit's code as the shop's orders show it, for example "TABLE 7". A QR link's ?table= value is matched
     * against it loosely (case, spaces and dashes ignored), see SalesUnit::matchKey().
     */
    public function code(int $number): string
    {
        return match ($this) {
            self::Table => 'TABLE '.$number,
            self::Street => 'STREET '.$number,
        };
    }

    /**
     * The sales unit name as the platform saves it on an order, for example "طاولة 7 (#7)".
     */
    public function unitName(int $number): string
    {
        return match ($this) {
            self::Table => 'طاولة '.$number.' (#'.$number.')',
            self::Street => 'شارع '.$number.' (#'.$number.')',
        };
    }

    public function isTable(): bool
    {
        return $this === self::Table;
    }

    public function getLabel(): string
    {
        return __('admin.sales_unit.kinds.'.$this->value);
    }
}
