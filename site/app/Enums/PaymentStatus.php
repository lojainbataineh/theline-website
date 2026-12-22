<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Cash and Visa are paid on delivery or pickup. A CliQ transfer waits until the team checks the receipt and enters
 * the transfer reference (paid), or rejects it with a reason (source/admin-audit.md, "CliQ").
 */
enum PaymentStatus: string implements HasColor, HasLabel
{
    case Unpaid = 'unpaid';
    case AwaitingReview = 'awaiting_review';
    case Paid = 'paid';
    case Rejected = 'rejected';

    public function label(?string $locale = null): string
    {
        return __('orders.payment_status.'.$this->value, [], $locale);
    }

    public function color(): string
    {
        return match ($this) {
            self::Unpaid => 'gray',
            self::AwaitingReview => 'warning',
            self::Paid => 'success',
            self::Rejected => 'danger',
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }

    public function getColor(): string
    {
        return $this->color();
    }
}
