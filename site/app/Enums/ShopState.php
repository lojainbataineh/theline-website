<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * The shop's ordering status. Open: orders as usual. Busy: orders still come in, with an extra wait the team picks.
 * Paused: the site takes no orders (the old "receiving orders" switch turned off).
 */
enum ShopState: string implements HasColor, HasLabel
{
    case Open = 'open';
    case Busy = 'busy';
    case Paused = 'paused';

    public function label(?string $locale = null): string
    {
        return __('status.state.'.$this->value, [], $locale);
    }

    public function acceptsOrders(): bool
    {
        return $this !== self::Paused;
    }

    public function getLabel(): string
    {
        return $this->label();
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Open => 'success',
            self::Busy => 'warning',
            self::Paused => 'danger',
        };
    }
}
