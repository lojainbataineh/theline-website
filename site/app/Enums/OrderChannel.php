<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * How an order reaches the customer. Table orders are saved as pickup from the branch plus the table and sales unit,
 * as on Baianati Platform; street orders carry the car type and colour.
 */
enum OrderChannel: string implements HasLabel
{
    case Delivery = 'delivery';
    case Pickup = 'pickup';
    case Table = 'table';
    case Street = 'street';

    public function label(?string $locale = null): string
    {
        return __('orders.channel.'.$this->value, [], $locale);
    }

    /**
     * The platform's delivery method field: home delivery, or pickup from the branch for every other channel.
     */
    public function deliveryMethod(): string
    {
        return $this === self::Delivery ? 'delivery' : 'pickup';
    }

    public function getLabel(): string
    {
        return $this->label();
    }
}
