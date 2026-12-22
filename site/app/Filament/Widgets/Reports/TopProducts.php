<?php

namespace App\Filament\Widgets\Reports;

use App\Shop\Money;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;

class TopProducts extends TableWidget
{
    use InteractsWithPageFilters, ReportWidget;

    protected static bool $isDiscovered = false;

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('admin.reports.top_products'))
            ->records(fn (): array => $this->report()->topProducts())
            ->paginated(false)
            ->columns([
                TextColumn::make('name')->label(__('admin.order.item'))->wrap(),
                TextColumn::make('qty')->label(__('admin.reports.qty')),
                TextColumn::make('sales')->label(__('admin.reports.sales_col'))->formatStateUsing(fn ($state): string => Money::format((float) $state)),
                TextColumn::make('margin')->label(__('admin.reports.margin_col'))->placeholder('—')
                    ->formatStateUsing(fn ($state): string => Money::format((float) $state)),
            ]);
    }
}
