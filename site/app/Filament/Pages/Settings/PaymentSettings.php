<?php

namespace App\Filament\Pages\Settings;

use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Payment methods (admin-audit.md "Checkout options" and "CliQ"): cash and Visa on delivery or pickup, CliQ with
 * alias and account holder name, and online card, which stays off until a gateway exists.
 */
class PaymentSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'settings/payments';

    public static function getNavigationLabel(): string
    {
        return __('admin.settings.payments');
    }

    public function getTitle(): string
    {
        return __('admin.settings.payments');
    }

    public static function keys(): array
    {
        return [
            'payments.cash.enabled',
            'payments.visa_on_delivery.enabled',
            'payments.cliq.enabled',
            'payments.cliq.alias',
            'payments.cliq.account_name',
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make(__('admin.settings.payments'))->description(__('admin.settings.payments_intro'))->schema([
                Toggle::make('payments.cash.enabled')->label(__('admin.settings.cash')),
                Toggle::make('payments.visa_on_delivery.enabled')->label(__('admin.settings.visa')),
                Toggle::make('payments.cliq.enabled')->label(__('admin.settings.cliq'))->live(),
                TextInput::make('payments.cliq.alias')->label(__('admin.settings.cliq_alias'))
                    ->required(fn (Get $get): bool => (bool) $get('payments.cliq.enabled'))->maxLength(40),
                TextInput::make('payments.cliq.account_name')->label(__('admin.settings.cliq_name'))
                    ->helperText(__('admin.settings.cliq_name_help'))
                    ->required(fn (Get $get): bool => (bool) $get('payments.cliq.enabled'))->maxLength(150),
                Toggle::make('card_locked')->label(__('admin.settings.card'))->helperText(__('admin.settings.card_help'))
                    ->default(false)->disabled()->dehydrated(false),
            ]),
        ]);
    }

    public static function checkValues(array $values): array
    {
        $anyOn = $values['payments.cash.enabled'] || $values['payments.visa_on_delivery.enabled'] || $values['payments.cliq.enabled'];

        return $anyOn ? [] : ['data.payments.cash.enabled' => __('admin.settings.one_payment')];
    }
}
