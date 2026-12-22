<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Payment methods saved on an order. The shop uses cash only today; Visa on delivery and CliQ are built but OFF,
 * and online card has no gateway, so it is shown as "not available" and never saved (source/admin-audit.md).
 */
enum PaymentMethod: string implements HasLabel
{
    case Cash = 'cash';
    case Visa = 'visa';
    case Cliq = 'cliq';

    public function label(?string $locale = null): string
    {
        return __('checkout.pay_'.$this->value, [], $locale);
    }

    /**
     * The key in config('shop.payments').
     */
    public function configKey(): string
    {
        return $this === self::Visa ? 'visa_on_delivery' : $this->value;
    }

    public function isEnabled(): bool
    {
        return (bool) config('shop.payments.'.$this->configKey().'.enabled');
    }

    /**
     * A CliQ transfer waits for the shop to check the receipt; the other methods are paid on delivery or pickup.
     */
    public function initialPaymentStatus(): PaymentStatus
    {
        return $this === self::Cliq ? PaymentStatus::AwaitingReview : PaymentStatus::Unpaid;
    }

    public function getLabel(): string
    {
        return $this->label();
    }
}
