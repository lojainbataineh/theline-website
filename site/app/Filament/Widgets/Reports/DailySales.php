<?php

namespace App\Filament\Widgets\Reports;

use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class DailySales extends ChartWidget
{
    use InteractsWithPageFilters, ReportWidget;

    protected static bool $isDiscovered = false;

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '260px';

    public function getHeading(): string
    {
        return __('admin.reports.daily');
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $daily = $this->report()->daily();

        return [
            'datasets' => [[
                'label' => __('admin.reports.sales'),
                'data' => array_values($daily),
                'backgroundColor' => '#CE1126',
                'borderColor' => '#CE1126',
            ]],
            'labels' => array_map(fn (string $day): string => substr($day, 5), array_keys($daily)),
        ];
    }
}
