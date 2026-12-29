<?php

namespace App\Filament\Pages\Settings;

/**
 * «محتوى الموقع»: about texts (App\Shop\SiteContent::GROUPS['about']).
 */
class AboutContent extends ContentPage
{
    protected static ?int $navigationSort = 3;

    public static function group(): string
    {
        return 'about';
    }
}
