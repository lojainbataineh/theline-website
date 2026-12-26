<?php

namespace App\Filament\Resources\Customers\Tables;

use App\Shop\Money;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CustomersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('orders_max_created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label(__('admin.customer.name'))->searchable()->weight('bold'),
                TextColumn::make('phone')->label(__('admin.customer.phone'))->searchable()->copyable(),
                TextColumn::make('orders_count')->label(__('admin.customer.orders_count'))->counts('orders')->sortable()->visibleFrom('md'),
                TextColumn::make('orders_sum_total')->label(__('admin.customer.orders_total'))->sum('orders', 'total')
                    ->formatStateUsing(fn ($state): string => Money::format((float) $state))->sortable()->visibleFrom('md'),
                TextColumn::make('orders_max_created_at')->label(__('admin.customer.last_order'))->max('orders', 'created_at')
                    ->since()->sortable()->visibleFrom('md'),
                TextColumn::make('created_at')->label(__('admin.customer.since'))->date('Y-m-d')->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
