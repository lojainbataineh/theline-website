<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Where a customer's rating stands: new ones wait for the shop's approval; approved ones show on «نبذة عنا»;
 * hidden ones stay in the admin only.
 */
enum RatingStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Hidden = 'hidden';

    public function getLabel(): string
    {
        return __('admin.rating.statuses.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Approved => 'success',
            self::Hidden => 'gray',
        };
    }
}
