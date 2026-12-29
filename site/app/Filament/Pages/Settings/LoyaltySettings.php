<?php

namespace App\Filament\Pages\Settings;

use App\Shop\Loyalty\Fils;
use App\Shop\Loyalty\Rule;
use App\Shop\Money;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Loyalty points (FEATURE-REVIEW item 13): on or off (off at launch), the rule "every [amount] JOD = [points] points"
 * with a live example, and whether the delivery fee counts. Only an owner with the "manage loyalty" permission.
 */
class LoyaltySettings extends SettingsPage
{
    /** Order amounts the live example shows; 9.60 JOD is the shop's average order. */
    public const EXAMPLES = [5.0, 9.6, 12.5, 30.0];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'loyalty/settings';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->canManageLoyalty();
    }

    public static function getNavigationGroup(): string
    {
        return __('admin.nav.loyalty');
    }

    public static function getNavigationLabel(): string
    {
        return __('loyalty.admin.settings');
    }

    public function getTitle(): string
    {
        return __('loyalty.admin.settings');
    }

    public static function keys(): array
    {
        return ['loyalty.enabled', 'loyalty.earn.amount', 'loyalty.earn.points', 'loyalty.include_delivery'];
    }

    public static function prepareValues(array $values): array
    {
        $values['loyalty.enabled'] = (bool) $values['loyalty.enabled'];
        $values['loyalty.include_delivery'] = (bool) $values['loyalty.include_delivery'];
        $values['loyalty.earn.amount'] = round((float) $values['loyalty.earn.amount'], 2);
        $values['loyalty.earn.points'] = (int) $values['loyalty.earn.points'];

        return $values;
    }

    public static function checkValues(array $values): array
    {
        $errors = [];
        if ($values['loyalty.earn.amount'] < 0.1 || $values['loyalty.earn.amount'] > 1000) {
            $errors['data.loyalty.earn.amount'] = __('loyalty.admin.amount_range');
        }
        if ($values['loyalty.earn.points'] < 1 || $values['loyalty.earn.points'] > 1000) {
            $errors['data.loyalty.earn.points'] = __('loyalty.admin.points_range');
        }

        return $errors;
    }

    /**
     * "5.00 JOD → 1 point" lines for the live example, from the values being typed.
     */
    public static function example(mixed $amount, mixed $points): string
    {
        if (! is_numeric($amount) || (float) $amount < 0.1 || ! is_numeric($points) || (int) $points < 1) {
            return __('loyalty.admin.example_wait');
        }

        $rule = new Rule(Fils::of(round((float) $amount, 2)), (int) $points, false);

        return collect(self::EXAMPLES)
            ->map(fn (float $total): string => __('loyalty.admin.example_line', ['total' => Money::format($total), 'n' => $rule->pointsFor(Fils::of($total))]))
            ->implode(' · ');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make(__('loyalty.admin.settings'))->description(__('loyalty.admin.settings_intro'))->columns(2)->schema([
                Toggle::make('loyalty.enabled')->label(__('loyalty.admin.enabled'))->helperText(__('loyalty.admin.enabled_help'))->columnSpanFull(),
                TextInput::make('loyalty.earn.amount')->label(__('loyalty.admin.amount'))->helperText(__('loyalty.admin.amount_help'))
                    ->numeric()->minValue(0.1)->maxValue(1000)->step(0.05)->suffix('JOD')->required()->live(debounce: 400),
                TextInput::make('loyalty.earn.points')->label(__('loyalty.admin.points'))->helperText(__('loyalty.admin.points_help'))
                    ->integer()->minValue(1)->maxValue(1000)->required()->live(debounce: 400),
                TextEntry::make('example')->label(__('loyalty.admin.example'))->columnSpanFull()
                    ->state(fn (Get $get): string => self::example($get('loyalty.earn.amount'), $get('loyalty.earn.points'))),
                Toggle::make('loyalty.include_delivery')->label(__('loyalty.admin.include_delivery'))
                    ->helperText(__('loyalty.admin.include_delivery_help'))->columnSpanFull(),
            ]),
        ]);
    }
}
