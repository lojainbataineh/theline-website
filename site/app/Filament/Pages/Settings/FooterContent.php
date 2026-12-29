<?php

namespace App\Filament\Pages\Settings;

/**
 * «محتوى الموقع»: footer texts (App\Shop\SiteContent::GROUPS['footer']).
 */
class FooterContent extends ContentPage
{
    protected static ?int $navigationSort = 5;

    public static function group(): string
    {
        return 'footer';
    }
}
