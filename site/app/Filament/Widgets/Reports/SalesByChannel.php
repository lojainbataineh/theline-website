<?php

namespace App\Filament\Widgets\Reports;

use App\Shop\Money;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;

class SalesByChannel extends TableWidget
{
    use InteractsWithPageFilters, ReportWidget;

    protected static bool $isDiscovered = false;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('admin.reports.by_channel'))
            ->records(fn (): array => $this->report()->byChannel())
            ->paginated(false)
            ->columns([
                TextColumn::make('name')->label(__('admin.order.channel')),
                TextColumn::make('orders')->label(__('admin.reports.orders')),
                TextColumn::make('sales')->label(__('admin.reports.sales_col'))->formatStateUsing(fn ($state): string => Money::format((float) $state)),
            ]);
    }
}
