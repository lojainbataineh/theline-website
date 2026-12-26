<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Orders\OrderActions;
use App\Models\Customer;
use App\Models\Order;
use App\Shop\Money;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Orders list (platform: filter by status, customer and table). Refreshes every 10 s.
 */
class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->poll('10s')
            ->columns([
                TextColumn::make('number')
                    ->label(__('admin.order.number'))
                    ->formatStateUsing(fn (int $state): string => '#'.$state)
                    ->weight('bold')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label(__('admin.common.created_at'))
                    ->since()
                    ->dateTimeTooltip('Y-m-d H:i')
                    ->sortable()->visibleFrom('md'),
                TextColumn::make('customer_name')
                    ->label(__('admin.order.customer'))
                    ->description(fn (Order $record): string => $record->customer_phone)
                    ->searchable(['customer_name', 'customer_phone'])->visibleFrom('md'),
                TextColumn::make('channel')
                    ->label(__('admin.order.channel'))
                    ->badge()
                    ->color('gray')->visibleFrom('md'),
                TextColumn::make('place')
                    ->label(__('admin.order.place'))
                    ->state(fn (Order $record): string => $record->channel === OrderChannel::Pickup ? '—' : $record->placeLabel())
                    ->limit(32)
                    ->toggleable()->visibleFrom('md'),
                TextColumn::make('payment_method')
                    ->label(__('admin.order.payment'))
                    ->description(fn (Order $record): ?string => $record->payment_status === PaymentStatus::Unpaid ? null : $record->payment_status->label())->visibleFrom('md'),
                TextColumn::make('total')
                    ->label(__('admin.order.total'))
                    ->formatStateUsing(fn ($state): string => Money::format((float) $state))
                    ->sortable(),
                TextColumn::make('status')
                    ->label(__('admin.order.status'))
                    ->badge(),
                TextColumn::make('reference')
                    ->label(__('admin.order.reference'))
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('admin.order.status'))->options(OrderStatus::class)->multiple(),
                SelectFilter::make('channel')->label(__('admin.order.channel'))->options(OrderChannel::class),
                SelectFilter::make('payment_method')->label(__('admin.order.payment_method'))->options(PaymentMethod::class),
                SelectFilter::make('payment_status')->label(__('admin.order.payment_status'))->options(PaymentStatus::class),
                SelectFilter::make('sales_unit_id')
                    ->label(__('admin.order.sales_unit'))
                    ->relationship('salesUnit', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('customer_id')
                    ->label(__('admin.order.customer'))
                    ->relationship('customer', 'name')
                    ->getOptionLabelFromRecordUsing(fn (Customer $record): string => $record->name.' · '.$record->phone)
                    ->searchable(['name', 'phone']),
                Filter::make('created_at')
                    ->schema([
                        DatePicker::make('from')->label(__('admin.common.from')),
                        DatePicker::make('until')->label(__('admin.common.until')),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('created_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('created_at', '<=', $date)))
                    ->indicateUsing(fn (array $data): array => array_values(array_filter([
                        ($data['from'] ?? null) ? __('admin.common.from').' '.$data['from'] : null,
                        ($data['until'] ?? null) ? __('admin.common.until').' '.$data['until'] : null,
                    ]))),
            ])
            ->filtersFormColumns(2)
            ->recordActions([
                OrderActions::accept(),
                ActionGroup::make([
                    ViewAction::make(),
                    OrderActions::advance(),
                    OrderActions::cancel(),
                    OrderActions::print(),
                ]),
            ]);
    }
}
