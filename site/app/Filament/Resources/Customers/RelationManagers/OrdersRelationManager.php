<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Shop\Money;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * A customer's orders, newest first; each row opens the order.
 */
class OrdersRelationManager extends RelationManager
{
    protected static string $relationship = 'orders';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.order.plural');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->recordUrl(fn (Order $record): string => OrderResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('number')->label(__('admin.order.number'))->formatStateUsing(fn (int $state): string => '#'.$state)->weight('bold'),
                TextColumn::make('created_at')->label(__('admin.common.created_at'))->dateTime('Y-m-d H:i')->visibleFrom('md'),
                TextColumn::make('channel')->label(__('admin.order.channel'))->badge()->color('gray')->visibleFrom('md'),
                TextColumn::make('payment_method')->label(__('admin.order.payment'))->visibleFrom('md'),
                TextColumn::make('total')->label(__('admin.order.total'))->formatStateUsing(fn ($state): string => Money::format((float) $state)),
                TextColumn::make('status')->label(__('admin.order.status'))->badge(),
            ]);
    }
}
