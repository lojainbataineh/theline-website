<?php

namespace App\Filament\Pages\Settings;

use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Order times (protocol Step 10, item 12): the default item time, minutes per km when Google does not answer, and the
 * delivery handover margin. The busy shop's extra minutes stay on the shop status (ShopStatus), not here.
 */
class TimesSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?int $navigationSort = 5;

    protected static ?string $slug = 'settings/times';

    /** @var array<string, list<string>> */
    public const RULES = [
        'times.item_minutes' => ['required', 'integer', 'min:0', 'max:120'],
        'times.minutes_per_km' => ['required', 'numeric', 'min:0.5', 'max:15'],
        'times.handover_minutes' => ['required', 'integer', 'min:0', 'max:60'],
    ];

    public static function getNavigationLabel(): string
    {
        return __('admin.settings.times');
    }

    public function getTitle(): string
    {
        return __('admin.settings.times');
    }

    public static function keys(): array
    {
        return array_keys(self::RULES);
    }

    public static function prepareValues(array $values): array
    {
        return [
            'times.item_minutes' => (int) $values['times.item_minutes'],
            'times.minutes_per_km' => round((float) $values['times.minutes_per_km'], 1),
            'times.handover_minutes' => (int) $values['times.handover_minutes'],
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make(__('admin.settings.times'))->description(__('admin.settings.times_intro'))->columns(3)->schema([
                TextInput::make('times.item_minutes')->label(__('admin.settings.item_minutes'))->helperText(__('admin.settings.item_minutes_help'))
                    ->integer()->minValue(0)->maxValue(120)->suffix(__('admin.settings.min'))->required(),
                TextInput::make('times.minutes_per_km')->label(__('admin.settings.minutes_per_km'))->helperText(__('admin.settings.minutes_per_km_help'))
                    ->numeric()->minValue(0.5)->maxValue(15)->step(0.5)->suffix(__('admin.settings.min'))->required(),
                TextInput::make('times.handover_minutes')->label(__('admin.settings.handover_minutes'))->helperText(__('admin.settings.handover_minutes_help'))
                    ->integer()->minValue(0)->maxValue(60)->suffix(__('admin.settings.min'))->required(),
            ]),
        ]);
    }
}
