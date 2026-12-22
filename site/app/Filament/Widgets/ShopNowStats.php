<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Shop\Money;
use App\Shop\SalesReport;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Dashboard: what is waiting now for everyone; today's and the last 30 days' sales for the owner.
 */
class ShopNowStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '15s';

    protected function getStats(): array
    {
        $stats = [
            Stat::make(__('admin.reports.pending_now'), Order::where('status', OrderStatus::Pending)->count())
                ->color('warning')
                ->url(route('ops.board'), shouldOpenInNewTab: true),
            Stat::make(__('admin.reports.working_now'), Order::open()->where('status', '!=', OrderStatus::Pending)->count()),
        ];

        if (auth()->user()?->isOwner()) {
            $today = (new SalesReport(today()->toDateString(), today()->toDateString()))->summary();
            $month = (new SalesReport)->summary();

            $stats[] = Stat::make(__('admin.reports.today'), Money::format($today['sales']))
                ->description(__('admin.reports.orders').': '.$today['orders']);
            $stats[] = Stat::make(__('admin.reports.last_30'), Money::format($month['sales']))
                ->description(__('admin.reports.orders').': '.$month['orders'].' · '.__('admin.reports.average').': '.Money::format($month['average']))
                ->chart(array_values((new SalesReport)->daily()))
                ->color('primary');
        }

        return $stats;
    }
}
