<?php

namespace App\Filament\Resources\Customers\Schemas;

use App\Models\Customer;
use App\Shop\Loyalty\Points;
use App\Shop\Money;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CustomerInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(4)->columnSpanFull()->schema([
                TextEntry::make('name')->label(__('admin.customer.name'))->weight('bold'),
                TextEntry::make('phone')->label(__('admin.customer.phone'))->url(fn (Customer $record): string => 'tel:'.$record->phone)->copyable(),
                TextEntry::make('orders_total')->label(__('admin.customer.orders_total'))
                    ->state(fn (Customer $record): string => Money::format((float) $record->orders()->sum('total'))),
                TextEntry::make('created_at')->label(__('admin.customer.since'))->date('Y-m-d'),
            ]),
            // Loyalty points (FEATURE-REVIEW item 13): the balance is the sum of the points record
            Section::make(__('loyalty.admin.points_section'))->columns(2)->columnSpanFull()->schema([
                TextEntry::make('loyalty_balance')->label(__('loyalty.balance'))->weight('bold')
                    ->state(fn (Customer $record): string => __('loyalty.points', ['n' => Points::balance($record)])),
                TextEntry::make('loyalty_pending')->label(__('loyalty.pending'))
                    ->state(fn (Customer $record): string => __('loyalty.points', ['n' => Points::pending($record)])),
            ]),
        ]);
    }
}
