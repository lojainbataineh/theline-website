<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\OrderStatusChange;
use App\Shop\Money;
use App\Shop\OrderTimes;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

/**
 * Order detail as on the platform: status, delivery method, address or table and sales unit (with the people count for
 * the per-person fee), customer, items with options and notes, totals, payment (with the CliQ receipt) and the
 * status history.
 */
class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        $money = fn ($state): string => Money::format((float) $state);

        return $schema->columns(3)->components([
            Grid::make(1)->columnSpan(['default' => 3, 'lg' => 2])->schema([
                Section::make(__('admin.order.summary'))->columns(3)->schema([
                    TextEntry::make('number')->label(__('admin.order.number'))->formatStateUsing(fn (int $state): string => '#'.$state)->weight('bold')->size('lg'),
                    TextEntry::make('status')->label(__('admin.order.status'))->badge(),
                    TextEntry::make('created_at')->label(__('admin.common.created_at'))->dateTime('Y-m-d H:i'),
                    TextEntry::make('channel')->label(__('admin.order.channel'))->badge()->color('gray'),
                    TextEntry::make('sales_unit')->label(__('admin.order.sales_unit'))
                        ->state(fn (Order $record): ?string => $record->salesUnit?->label() ?? $record->sales_unit_name)
                        ->visible(fn (Order $record): bool => in_array($record->channel, [OrderChannel::Table, OrderChannel::Street], true)),
                    TextEntry::make('table_code')->label(__('admin.order.table_code'))->visible(fn (Order $record): bool => filled($record->table_code)),
                    TextEntry::make('people')->label(__('admin.order.people'))->visible(fn (Order $record): bool => $record->people > 0),
                    TextEntry::make('prep_minutes')->label(__('admin.order.prep'))->formatStateUsing(fn (int $state): string => __('admin.order.minutes', ['n' => $state])),
                    TextEntry::make('estimate_minutes')->label(__('admin.order.estimate'))->placeholder('—')
                        ->formatStateUsing(fn (?int $state, Order $record): string => __('admin.order.minutes', ['n' => $state])
                            .($record->drive_minutes !== null ? ' · '.__('admin.order.drive', ['n' => $record->drive_minutes]) : '')),
                    TextEntry::make('promised_at')->label(__('admin.order.promised'))->placeholder('—')
                        ->formatStateUsing(fn ($state, Order $record): string => OrderTimes::clock($record->promised_at).(OrderTimes::isLate($record) ? ' · '.__('ops.time.late') : '')),
                    TextEntry::make('reference')->label(__('admin.order.reference'))->copyable()->fontFamily('mono'),
                ]),

                Section::make(__('admin.order.address'))->columns(3)
                    ->visible(fn (Order $record): bool => $record->channel === OrderChannel::Delivery)
                    ->schema([
                        TextEntry::make('address.building')->label(__('admin.order.building'))->placeholder('—'),
                        TextEntry::make('address.street')->label(__('admin.order.street'))->placeholder('—'),
                        TextEntry::make('address.apartment')->label(__('admin.order.apartment'))->placeholder('—'),
                        TextEntry::make('address.floor')->label(__('admin.order.floor'))->placeholder('—'),
                        TextEntry::make('distance_km')->label(__('admin.order.distance'))
                            ->formatStateUsing(fn ($state, Order $record): string => __('admin.order.km', ['n' => rtrim(rtrim(number_format((float) $state, 2), '0'), '.')])
                                .($record->distanceEstimated() ? ' ('.__('ops.estimated').')' : ''))
                            ->url(fn (Order $record): ?string => $record->mapUrl(), shouldOpenInNewTab: true),
                        TextEntry::make('address.directions')->label(__('admin.order.directions'))->placeholder('—')->columnSpanFull(),
                    ]),

                Section::make(__('admin.rating.order_section'))->columns(3)
                    ->visible(fn (Order $record): bool => $record->rating !== null)
                    ->schema([
                        TextEntry::make('rating.stars')->label(__('admin.rating.stars'))
                            ->formatStateUsing(fn ($state): string => str_repeat('★', (int) $state).str_repeat('☆', 5 - (int) $state))
                            ->color(fn (Order $record): string => $record->rating?->isLow() ? 'danger' : 'warning'),
                        TextEntry::make('rating_reasons')->label(__('admin.rating.reasons'))
                            ->state(fn (Order $record): string => implode('، ', $record->rating?->reasonLabels() ?? []))->placeholder('—'),
                        TextEntry::make('rating.comment')->label(__('admin.rating.comment'))->placeholder('—'),
                    ]),

                // Loyalty points and the reward (FEATURE-REVIEW item 13); hidden for orders placed while points were off
                Section::make(__('loyalty.admin.order_section'))->columns(3)
                    ->visible(fn (Order $record): bool => $record->hasLoyalty() || $record->reward !== null || (int) $record->points_redeemed > 0)
                    ->schema([
                        TextEntry::make('loyalty_points')->label(__('loyalty.admin.order_points'))
                            ->formatStateUsing(fn ($state, Order $record): string => __('loyalty.points', ['n' => (int) $state]).' — '.self::pointsState($record)),
                        TextEntry::make('reward_name')->label(__('loyalty.reward_row'))
                            ->state(fn (Order $record): ?string => $record->rewardName())->placeholder('—'),
                        TextEntry::make('reward_points')->label(__('loyalty.admin.order_spent'))
                            ->formatStateUsing(fn ($state, Order $record): string => __('loyalty.points', ['n' => (int) $state]).' · '.Money::format((float) $record->reward_value))
                            ->visible(fn (Order $record): bool => $record->reward !== null),
                        TextEntry::make('points_redeemed')->label(__('loyalty.redeem.admin_order'))
                            ->formatStateUsing(fn ($state, Order $record): string => $record->pointsDiscountLabel().': −'.Money::format((float) $record->points_discount))
                            ->visible(fn (Order $record): bool => (int) $record->points_redeemed > 0),
                    ]),

                Section::make(__('admin.order.car'))->columns(2)
                    ->visible(fn (Order $record): bool => $record->channel === OrderChannel::Street)
                    ->schema([
                        TextEntry::make('car_type')->label(__('admin.order.car_type')),
                        TextEntry::make('car_color')->label(__('admin.order.car_color')),
                    ]),

                Section::make(__('admin.order.lines'))->schema([
                    RepeatableEntry::make('lines')->hiddenLabel()
                        ->table([
                            TableColumn::make(__('admin.order.qty'))->width('4rem'),
                            TableColumn::make(__('admin.order.item')),
                            TableColumn::make(__('admin.order.total'))->width('8rem'),
                        ])
                        ->schema([
                            TextEntry::make('qty')->label(__('admin.order.qty'))->formatStateUsing(fn (int $state): string => $state.'×')->weight('bold'),
                            TextEntry::make('name')->label(__('admin.order.item'))
                                ->state(fn (OrderLine $record): string => app()->getLocale() === 'en' ? ($record->name_en ?: $record->name_ar) : $record->name_ar)
                                ->weight('bold')
                                ->helperText(fn (OrderLine $record): ?string => collect([$record->reward ? '🎁 '.__('loyalty.reward_row') : null, $record->optionsText(), $record->note ? '📝 '.$record->note : null])->filter()->implode(' — ') ?: null),
                            TextEntry::make('total')->label(__('admin.order.total'))->formatStateUsing($money),
                        ]),
                    TextEntry::make('notes')->label(__('admin.order.notes'))->visible(fn (Order $record): bool => filled($record->notes)),
                    Grid::make(['default' => 2, 'md' => 4])->schema([
                        TextEntry::make('subtotal')->label(__('admin.order.subtotal'))->formatStateUsing($money),
                        TextEntry::make('delivery_fee')->label(__('admin.order.delivery_fee'))->formatStateUsing($money)
                            ->visible(fn (Order $record): bool => $record->channel === OrderChannel::Delivery),
                        TextEntry::make('person_fee')->label(__('admin.order.person_fee'))->formatStateUsing($money)
                            ->visible(fn (Order $record): bool => (float) $record->person_fee > 0),
                        TextEntry::make('discount')->label(__('admin.order.discount'))->formatStateUsing($money)
                            ->helperText(fn (Order $record): ?string => (int) $record->points_redeemed > 0 ? $record->pointsDiscountLabel().': −'.Money::format((float) $record->points_discount) : null),
                        TextEntry::make('total')->label(__('admin.order.total'))->formatStateUsing($money)->weight('bold')->size('lg')->color('primary'),
                    ]),
                ]),
            ]),

            Grid::make(1)->columnSpan(['default' => 3, 'lg' => 1])->schema([
                Section::make(__('admin.order.customer'))->schema([
                    TextEntry::make('customer_name')->label(__('admin.customer.name')),
                    TextEntry::make('customer_phone')->label(__('admin.order.phone'))->url(fn (Order $record): string => 'tel:'.$record->customer_phone)->copyable(),
                ]),

                Section::make(__('admin.order.payment'))->schema([
                    TextEntry::make('payment_method')->label(__('admin.order.payment_method')),
                    TextEntry::make('payment_status')->label(__('admin.order.payment_status'))->badge(),
                    TextEntry::make('payment_reference')->label(__('admin.order.payment_reference'))->visible(fn (Order $record): bool => filled($record->payment_reference))->copyable(),
                    TextEntry::make('payment_note')->label(__('admin.order.payment_note'))->visible(fn (Order $record): bool => filled($record->payment_note)),
                    TextEntry::make('payment_reviewer')->label(__('admin.order.reviewed_by'))
                        ->state(fn (Order $record): ?string => $record->paymentReviewer ? $record->paymentReviewer->name.' · '.$record->payment_reviewed_at?->format('Y-m-d H:i') : null)
                        ->visible(fn (Order $record): bool => $record->payment_reviewed_by !== null),
                    ImageEntry::make('receipt')->label(__('admin.order.receipt'))
                        ->state(fn (Order $record): string => route('ops.receipt', $record))
                        ->url(fn (Order $record): string => route('ops.receipt', $record), shouldOpenInNewTab: true)
                        ->checkFileExistence(false)
                        ->imageHeight('16rem')
                        ->visible(fn (Order $record): bool => filled($record->receipt_path) && ! Str::endsWith(strtolower($record->receipt_path), '.pdf')),
                    TextEntry::make('receipt_link')->label(__('admin.order.receipt'))
                        ->state(__('admin.order.receipt_open'))
                        ->url(fn (Order $record): string => route('ops.receipt', $record), shouldOpenInNewTab: true)
                        ->color('primary')
                        ->visible(fn (Order $record): bool => $record->payment_method === PaymentMethod::Cliq && filled($record->receipt_path)),
                ]),

                Section::make(__('admin.order.history'))->schema([
                    RepeatableEntry::make('statusChanges')->hiddenLabel()->contained(false)->schema([
                        TextEntry::make('to_status')->hiddenLabel()->badge()
                            ->formatStateUsing(fn (OrderStatusChange $record): string => $record->label())
                            ->helperText(fn (OrderStatusChange $record): string => $record->created_at->format('Y-m-d H:i').' · '
                                .($record->user?->name ?? __('admin.order.customer_self'))
                                .($record->reason ? ' — '.$record->reason : '')),
                    ]),
                ]),
            ]),
        ]);
    }

    /** Pending, added, or nothing (cancelled), as the team reads it. */
    private static function pointsState(Order $record): string
    {
        return match ($record->status) {
            OrderStatus::Completed => __('loyalty.admin.state_added'),
            OrderStatus::Cancelled => __('loyalty.admin.state_none'),
            default => __('loyalty.admin.state_pending'),
        };
    }
}
