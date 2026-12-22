<?php

namespace App\Filament\Widgets\Reports;

use App\Shop\SalesReport;

/**
 * Report widgets read the period from the Reports page's filters.
 *
 * @property array<string, mixed>|null $pageFilters
 */
trait ReportWidget
{
    public static function canView(): bool
    {
        return (bool) auth()->user()?->isOwner();
    }

    protected function report(): SalesReport
    {
        return new SalesReport($this->pageFilters['from'] ?? null, $this->pageFilters['until'] ?? null);
    }
}
