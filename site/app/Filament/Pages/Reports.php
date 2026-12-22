<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\Reports\DailySales;
use App\Filament\Widgets\Reports\SalesByChannel;
use App\Filament\Widgets\Reports\SalesSummary;
use App\Filament\Widgets\Reports\TopCustomers;
use App\Filament\Widgets\Reports\TopProducts;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Simple sales reports for a period (default: the last 30 days). Owner only.
 */
class Reports extends BaseDashboard
{
    use HasFiltersForm;

    protected static string $routePath = 'reports';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isOwner();
    }

    public static function getNavigationGroup(): string
    {
        return __('admin.nav.reports');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.reports.title');
    }

    public function getTitle(): string
    {
        return __('admin.reports.title');
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('admin.reports.period'))->columns(2)->schema([
                DatePicker::make('from')->label(__('admin.common.from'))->default(today()->subDays(29)->toDateString())->maxDate(today()),
                DatePicker::make('until')->label(__('admin.common.until'))->default(today()->toDateString())->maxDate(today()),
            ])->columnSpanFull(),
        ]);
    }

    public function getWidgets(): array
    {
        return [SalesSummary::class, DailySales::class, TopProducts::class, TopCustomers::class, SalesByChannel::class];
    }

    public function getColumns(): int|array
    {
        return ['default' => 1, 'lg' => 2];
    }
}
