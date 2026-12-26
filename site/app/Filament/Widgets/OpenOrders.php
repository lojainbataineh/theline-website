<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Shop\Money;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * Dashboard: the latest open orders, each opening its detail.
 */
class OpenOrders extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('admin.reports.latest'))
            ->emptyStateHeading(__('admin.reports.no_open'))
            ->query(Order::open()->with('salesUnit')->latest('id'))
            ->poll('10s')
            ->paginated([10])
            ->recordUrl(fn (Order $record): string => OrderResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('number')->label(__('admin.order.number'))->formatStateUsing(fn (int $state): string => '#'.$state)->weight('bold'),
                TextColumn::make('created_at')->label(__('admin.common.created_at'))->since()->visibleFrom('md'),
                TextColumn::make('customer_name')->label(__('admin.order.customer')),
                TextColumn::make('channel')->label(__('admin.order.channel'))->badge()->color('gray')->visibleFrom('md'),
                TextColumn::make('total')->label(__('admin.order.total'))->formatStateUsing(fn ($state): string => Money::format((float) $state)),
                TextColumn::make('status')->label(__('admin.order.status'))->badge(),
            ]);
    }
}
