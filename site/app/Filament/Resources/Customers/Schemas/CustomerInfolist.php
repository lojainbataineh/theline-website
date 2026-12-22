<?php

namespace App\Filament\Resources\Customers\Schemas;

use App\Models\Customer;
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
        ]);
    }
}
