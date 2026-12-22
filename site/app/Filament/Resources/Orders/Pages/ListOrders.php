<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Shop\OrdersCsv;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label(__('admin.order.export'))
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->authorize(fn (): bool => auth()->user()->can('export', Order::class))
                ->action(fn (): StreamedResponse => OrdersCsv::download($this->getFilteredSortedTableQuery())),
        ];
    }

    public function getTabs(): array
    {
        return [
            'open' => Tab::make(__('admin.order.tabs.open'))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereNotIn('status', [OrderStatus::Completed, OrderStatus::Cancelled]))
                ->badge(fn (): int => Order::open()->count()),
            'cliq' => Tab::make(__('admin.order.tabs.cliq'))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->where('payment_method', PaymentMethod::Cliq)
                    ->where('payment_status', PaymentStatus::AwaitingReview))
                ->badge(fn (): int => Order::where('payment_method', PaymentMethod::Cliq)->where('payment_status', PaymentStatus::AwaitingReview)->count())
                ->badgeColor('warning'),
            'all' => Tab::make(__('admin.order.tabs.all')),
        ];
    }
}
