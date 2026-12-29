<?php

namespace App\Filament\Pages\Settings;

/**
 * «محتوى الموقع»: branches texts (App\Shop\SiteContent::GROUPS['branches']).
 */
class BranchesContent extends ContentPage
{
    protected static ?int $navigationSort = 4;

    public static function group(): string
    {
        return 'branches';
    }
}
