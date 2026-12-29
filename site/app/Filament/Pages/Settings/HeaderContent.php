<?php

namespace App\Filament\Pages\Settings;

/**
 * «محتوى الموقع»: header texts (App\Shop\SiteContent::GROUPS['header']).
 */
class HeaderContent extends ContentPage
{
    protected static ?int $navigationSort = 1;

    public static function group(): string
    {
        return 'header';
    }
}
