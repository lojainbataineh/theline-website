<?php

namespace App\Filament\Pages\Settings;

use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Storefront settings (admin-audit.md "Storefront settings" and "Checkout options"): call the waiter, the per-person
 * fee for QR table orders, the people-count pop-up and checkout texts (empty = the site's own wording), and the
 * contact details shown on the site.
 */
class StorefrontSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static ?int $navigationSort = 4;

    protected static ?string $slug = 'settings/storefront';

    public static function getNavigationLabel(): string
    {
        return __('admin.settings.storefront');
    }

    public function getTitle(): string
    {
        return __('admin.settings.storefront');
    }

    public static function keys(): array
    {
        return [
            'sales_units.call_waiter',
            'sales_units.per_person_fee',
            'sales_units.order_popup.title.ar',
            'sales_units.order_popup.text.ar',
            'sales_units.order_popup.title.en',
            'sales_units.order_popup.text.en',
            'sales_units.per_person_note.ar',
            'sales_units.per_person_note.en',
            'contact.phone',
            'contact.whatsapp',
            'contact.email',
            'contact.instagram',
            'contact.facebook',
            'contact.address.ar',
            'contact.address.en',
            'contact.hours.ar',
            'contact.hours.en',
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make(__('admin.settings.tables'))->description(__('admin.settings.tables_intro'))->columns(2)->schema([
                Toggle::make('sales_units.call_waiter')->label(__('admin.settings.call_waiter')),
                TextInput::make('sales_units.per_person_fee')->label(__('admin.settings.per_person_fee'))
                    ->helperText(__('admin.settings.per_person_fee_help'))->numeric()->minValue(0)->maxValue(20)->step(0.05)->required(),
                TextInput::make('sales_units.order_popup.title.ar')->label(__('admin.settings.popup_title_ar'))
                    ->placeholder(__('shop.people_title', [], 'ar'))->maxLength(120),
                TextInput::make('sales_units.order_popup.title.en')->label(__('admin.settings.popup_title_en'))
                    ->placeholder(__('shop.people_title', [], 'en'))->maxLength(120),
                Textarea::make('sales_units.order_popup.text.ar')->label(__('admin.settings.popup_text_ar'))
                    ->placeholder(__('admin.settings.popup_default'))->rows(3)->maxLength(500),
                Textarea::make('sales_units.order_popup.text.en')->label(__('admin.settings.popup_text_en'))
                    ->placeholder(__('admin.settings.popup_default'))->rows(3)->maxLength(500),
                Textarea::make('sales_units.per_person_note.ar')->label(__('admin.settings.person_note_ar'))->rows(2)->maxLength(500),
                Textarea::make('sales_units.per_person_note.en')->label(__('admin.settings.person_note_en'))->rows(2)->maxLength(500),
            ]),
            Section::make(__('admin.settings.contact'))->columns(2)->schema([
                TextInput::make('contact.phone')->label(__('admin.settings.phone'))->tel()->required()->maxLength(20),
                TextInput::make('contact.whatsapp')->label(__('admin.settings.whatsapp'))->helperText(__('admin.settings.whatsapp_help'))
                    ->url()->required()->maxLength(255),
                TextInput::make('contact.email')->label(__('admin.settings.email'))->email()->required()->maxLength(255),
                TextInput::make('contact.instagram')->label(__('admin.settings.instagram'))->url()->maxLength(255),
                TextInput::make('contact.facebook')->label(__('admin.settings.facebook'))->url()->maxLength(255),
                TextInput::make('contact.address.ar')->label(__('admin.settings.address_ar'))->required()->maxLength(160),
                TextInput::make('contact.address.en')->label(__('admin.settings.address_en'))->required()->maxLength(160),
                TextInput::make('contact.hours.ar')->label(__('admin.settings.hours_ar'))->required()->maxLength(120),
                TextInput::make('contact.hours.en')->label(__('admin.settings.hours_en'))->required()->maxLength(120),
            ]),
        ]);
    }

    /**
     * Empty texts are kept as empty strings, so the site falls back to its own wording; the fee is kept as a number.
     */
    public static function prepareValues(array $values): array
    {
        foreach ($values as $key => $value) {
            if ($value === null && str_starts_with($key, 'sales_units.') && $key !== 'sales_units.call_waiter') {
                $values[$key] = '';
            }
        }

        $values['sales_units.per_person_fee'] = round((float) $values['sales_units.per_person_fee'], 2);

        return $values;
    }
}
