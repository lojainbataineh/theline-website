<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\OpenOrders;
use App\Filament\Widgets\ShopNowStats;
use App\Filament\Widgets\ShopStatusControl;
use Filament\Pages\Dashboard as BaseDashboard;

/**
 * The admin's home: the shop status (open, busy, paused) for the owner and staff, orders waiting now and the latest open orders; sales figures for the owner.
 */
class Dashboard extends BaseDashboard
{
    public function getWidgets(): array
    {
        return [ShopStatusControl::class, ShopNowStats::class, OpenOrders::class];
    }

    public function getColumns(): int|array
    {
        return 1;
    }
}
