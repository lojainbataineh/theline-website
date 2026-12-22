<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Shop team roles: the owner manages everything, staff work the orders and the live orders screen.
 */
enum UserRole: string implements HasLabel
{
    case Owner = 'owner';
    case Staff = 'staff';

    public function label(?string $locale = null): string
    {
        return __('admin.role.'.$this->value, [], $locale);
    }

    public function getLabel(): string
    {
        return $this->label();
    }
}
