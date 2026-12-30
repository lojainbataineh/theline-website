<?php

namespace App\Filament\Pages\Settings;

use App\Shop\DeliveryPricing;
use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ViewField;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Delivery pricing (admin-audit.md "Delivery pricing"): flat fee per driving-distance band, blocked past the last
 * band; the store location the distance starts from (also the map pin on the about and contact pages); pickup on or
 * off. Home delivery is off at launch with no bands; it cannot be switched on without at least one band.
 */
class DeliverySettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'settings/delivery';

    public static function getNavigationLabel(): string
    {
        return __('admin.settings.delivery');
    }

    public function getTitle(): string
    {
        return __('admin.settings.delivery');
    }

    public static function keys(): array
    {
        return [
            'delivery.enabled',
            'pickup.enabled',
            'delivery.bands',
            'delivery.min_order',
            'delivery.origin.lat',
            'delivery.origin.lng',
            'delivery.origin.address',
            'contact.map.lat',
            'contact.map.lng',
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make(__('admin.settings.delivery'))->description(__('admin.settings.delivery_intro'))->columns(2)->schema([
                Toggle::make('delivery.enabled')->label(__('admin.settings.delivery_on')),
                Toggle::make('pickup.enabled')->label(__('admin.settings.pickup_on')),
                // Optional: empty or 0 means no minimum. Delivery orders only.
                TextInput::make('delivery.min_order')->label(__('admin.settings.min_order'))->helperText(__('admin.settings.min_order_help'))
                    ->numeric()->minValue(0)->maxValue(100)->step(0.05),
            ]),
            Section::make(__('admin.settings.bands'))->schema([
                Repeater::make('delivery.bands')->hiddenLabel()
                    ->addActionLabel(__('admin.settings.band'))
                    ->reorderable(false)
                    ->columns(3)
                    ->schema([
                        TextInput::make('from')->label(__('admin.settings.band_from'))->numeric()->minValue(0)->maxValue(200)->step(0.1)->required(),
                        TextInput::make('to')->label(__('admin.settings.band_to'))->numeric()->minValue(0.1)->maxValue(200)->step(0.1)->required(),
                        TextInput::make('fee')->label(__('admin.settings.band_fee'))->numeric()->minValue(0)->maxValue(100)->step(0.05)->required(),
                    ]),
            ]),
            Section::make(__('admin.settings.origin'))->description(__('admin.settings.origin_help'))->columns(2)->schema([
                // Place the pin on the map, search or use this device's location; it fills the two fields below.
                ViewField::make('pin_map')->view('filament.shop-pin-map')->dehydrated(false)->columnSpanFull(),
                TextInput::make('delivery.origin.lat')->label(__('admin.settings.lat'))->numeric()->minValue(-90)->maxValue(90)->required(),
                TextInput::make('delivery.origin.lng')->label(__('admin.settings.lng'))->numeric()->minValue(-180)->maxValue(180)->required(),
                TextInput::make('delivery.origin.address')->label(__('admin.settings.origin_address'))->maxLength(200)->columnSpanFull(),
            ]),
        ]);
    }

    public static function checkValues(array $values): array
    {
        if ($values['delivery.enabled'] && empty($values['delivery.bands'])) {
            return ['data.delivery.enabled' => __('admin.settings.bands_needed')];
        }

        $previousTo = null;

        foreach (array_values($values['delivery.bands'] ?? []) as $band) {
            $from = (float) $band['from'];
            $to = (float) $band['to'];

            if ($to <= $from || ($previousTo !== null && $from < $previousTo)) {
                return ['data.delivery.bands' => __('admin.settings.bands_order')];
            }

            $previousTo = $to;
        }

        return [];
    }

    /**
     * Bands with a gap are saved, and the owner is told which distances get no delivery.
     */
    public static function warnings(array $values): array
    {
        return DeliveryPricing::gapWarnings($values['delivery.bands'] ?? []);
    }

    /**
     * Bands are kept as numbers, in order of distance.
     */
    public static function prepareValues(array $values): array
    {
        $values['delivery.bands'] = collect($values['delivery.bands'] ?? [])
            ->map(fn (array $band): array => ['from' => (float) $band['from'], 'to' => (float) $band['to'], 'fee' => round((float) $band['fee'], 2)])
            ->sortBy('from')
            ->values()
            ->all();

        // Empty or 0 = no minimum
        $minimum = round((float) ($values['delivery.min_order'] ?? 0), 2);
        $values['delivery.min_order'] = $minimum > 0 ? $minimum : null;

        $values['delivery.origin.lat'] = (float) $values['delivery.origin.lat'];
        $values['delivery.origin.lng'] = (float) $values['delivery.origin.lng'];

        // The about and contact pages show the same pin
        $values['contact.map.lat'] = $values['delivery.origin.lat'];
        $values['contact.map.lng'] = $values['delivery.origin.lng'];

        return $values;
    }
}
