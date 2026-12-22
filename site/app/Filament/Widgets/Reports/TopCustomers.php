<?php

namespace App\Filament\Widgets\Reports;

use App\Shop\Money;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;

class TopCustomers extends TableWidget
{
    use InteractsWithPageFilters, ReportWidget;

    protected static bool $isDiscovered = false;

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('admin.reports.top_customers'))
            ->records(fn (): array => $this->report()->topCustomers())
            ->paginated(false)
            ->columns([
                TextColumn::make('name')->label(__('admin.customer.name'))->description(fn (array $record): string => $record['phone']),
                TextColumn::make('orders')->label(__('admin.reports.orders')),
                TextColumn::make('sales')->label(__('admin.reports.sales_col'))->formatStateUsing(fn ($state): string => Money::format((float) $state)),
            ]);
    }
}
