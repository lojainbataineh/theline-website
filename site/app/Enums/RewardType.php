<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * What a loyalty reward gives: a discount in JOD on the items, a free menu item, or free delivery (shown only while
 * home delivery is switched on; it is OFF at launch, BRIEF 8.2).
 */
enum RewardType: string implements HasLabel
{
    case Discount = 'discount';
    case FreeItem = 'free_item';
    case FreeDelivery = 'free_delivery';

    public function label(?string $locale = null): string
    {
        return __('loyalty.type.'.$this->value, [], $locale);
    }

    public function getLabel(): string
    {
        return $this->label();
    }
}
