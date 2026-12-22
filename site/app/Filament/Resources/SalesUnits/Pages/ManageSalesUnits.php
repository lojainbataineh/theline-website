<?php

namespace App\Filament\Resources\SalesUnits\Pages;

use App\Filament\Resources\SalesUnits\SalesUnitResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageSalesUnits extends ManageRecords
{
    protected static string $resource = SalesUnitResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('printAll')
                ->label(__('admin.sales_unit.print_all'))
                ->icon(Heroicon::OutlinedPrinter)
                ->color('gray')
                ->url(route('ops.qr'), shouldOpenInNewTab: true),
            CreateAction::make(),
        ];
    }
}
