<?php

namespace App\Filament\Pages\Settings;

/**
 * «محتوى الموقع»: home texts (App\Shop\SiteContent::GROUPS['home']).
 */
class HomeContent extends ContentPage
{
    protected static ?int $navigationSort = 2;

    public static function group(): string
    {
        return 'home';
    }
}
