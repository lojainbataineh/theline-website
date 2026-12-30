<?php

namespace App\Filament\Widgets\Reports;

use App\Shop\Money;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SalesSummary extends StatsOverviewWidget
{
    use InteractsWithPageFilters, ReportWidget;

    protected static bool $isDiscovered = false;

    protected function getStats(): array
    {
        $summary = $this->report()->summary();

        return [
            Stat::make(__('admin.reports.sales'), Money::format($summary['sales']))->color('primary'),
            Stat::make(__('admin.reports.orders'), $summary['orders'])->description(__('admin.reports.orders_help')),
            Stat::make(__('admin.reports.average'), Money::format($summary['average'])),
            Stat::make(__('admin.reports.person_fees'), Money::format($summary['person_fees'])),
            Stat::make(__('admin.reports.delivery_fees'), Money::format($summary['delivery_fees'])),
            Stat::make(__('admin.reports.offer_discounts'), Money::format($summary['offer_discounts']))->description(__('admin.reports.offer_discounts_help')),
            Stat::make(__('admin.reports.reward_discounts'), Money::format($summary['reward_discounts']))
                ->description(__('admin.reports.reward_discounts_help', ['n' => $summary['rewards_used']])),
            Stat::make(__('loyalty.redeem.report'), Money::format($summary['points_discounts']))
                ->description(__('loyalty.redeem.report_help', ['n' => $summary['points_orders'], 'p' => $summary['points_redeemed']])),
            Stat::make(__('admin.reports.cancelled'), $summary['cancelled'])->color('danger'),
            Stat::make(__('admin.reports.margin'), $summary['margin'] === null ? '—' : Money::format($summary['margin']))
                ->description($summary['margin'] === null
                    ? __('admin.reports.no_cost')
                    : __('admin.reports.margin_help', ['n' => $summary['costed_products'], 't' => $summary['sold_products']])),
        ];
    }
}
