<?php

namespace App\Filament\Pages\Settings;

use App\Shop\OpeningHours;
use BackedEnum;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Working hours (protocol Step 10, item 10): each day open or closed, from and until (an end at or before the start
 * runs past midnight), and "stop orders N minutes before closing". The team's pause stays on the shop status.
 */
class HoursSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 4;

    protected static ?string $slug = 'settings/hours';

    /** @var array<string, list<string>> */
    public const RULES = [
        'hours.days' => ['required', 'array', 'size:7'],
        'hours.days.*.day' => ['required', 'string', 'distinct', 'in:sat,sun,mon,tue,wed,thu,fri'],
        'hours.days.*.open' => ['required', 'boolean'],
        'hours.days.*.from' => ['required', 'date_format:H:i'],
        'hours.days.*.until' => ['required', 'date_format:H:i'],
        'hours.stop_before_minutes' => ['required', 'integer', 'min:0', 'max:180'],
    ];

    public static function getNavigationLabel(): string
    {
        return __('admin.settings.hours');
    }

    public function getTitle(): string
    {
        return __('admin.settings.hours');
    }

    public static function keys(): array
    {
        return ['hours.days', 'hours.stop_before_minutes'];
    }

    /**
     * Seven days in the week's order (Saturday first), times as "HH:MM".
     */
    public static function prepareValues(array $values): array
    {
        $given = collect($values['hours.days'] ?? [])->keyBy('day');

        $values['hours.days'] = collect(OpeningHours::WEEK)->map(fn (string $day): array => [
            'day' => $day,
            'open' => (bool) ($given[$day]['open'] ?? false),
            'from' => OpeningHours::time($given[$day]['from'] ?? '09:00'),
            'until' => OpeningHours::time($given[$day]['until'] ?? '02:00'),
        ])->all();
        $values['hours.stop_before_minutes'] = (int) ($values['hours.stop_before_minutes'] ?? 0);

        return $values;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make(__('admin.settings.hours'))->description(__('admin.settings.hours_intro'))->schema([
                Repeater::make('hours.days')->hiddenLabel()
                    ->addable(false)->deletable(false)->reorderable(false)
                    ->itemLabel(fn (array $state): string => __('hours.days.'.($state['day'] ?? 'sat')))
                    ->columns(3)
                    ->schema([
                        Hidden::make('day'),
                        Toggle::make('open')->label(__('admin.settings.day_open'))->inline(false),
                        TimePicker::make('from')->label(__('admin.settings.day_from'))->seconds(false)->required(),
                        TimePicker::make('until')->label(__('admin.settings.day_until'))->seconds(false)->helperText(__('admin.settings.day_until_help'))->required(),
                    ]),
                TextInput::make('hours.stop_before_minutes')->label(__('admin.settings.stop_before'))->helperText(__('admin.settings.stop_before_help'))
                    ->integer()->minValue(0)->maxValue(180)->suffix(__('admin.settings.min'))->required(),
            ]),
        ]);
    }
}
