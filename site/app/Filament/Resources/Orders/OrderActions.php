<?php

namespace App\Filament\Resources\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use App\Shop\OrderTimes;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use InvalidArgumentException;

/**
 * The buttons that move an order on, the same rules as the live orders screen and the app: Accept sets Confirmed,
 * then one next step at a time; Cancel and a CliQ rejection need a reason; a CliQ confirmation needs the reference.
 */
final class OrderActions
{
    /**
     * @return list<Action>
     */
    public static function all(): array
    {
        return [self::accept(), self::advance(), self::sooner(), self::later(), self::confirmPayment(), self::rejectPayment(), self::cancel(), self::print()];
    }

    public static function accept(): Action
    {
        return Action::make('accept')
            ->label(__('admin.order.accept'))
            ->icon(Heroicon::OutlinedCheck)
            ->color('success')
            ->visible(fn (Order $record): bool => $record->status === OrderStatus::Pending)
            ->authorize(fn (Order $record): bool => self::user()->can('work', $record))
            // The team accepts with the worked-out minutes or changes them in steps of 5 (protocol Step 10, item 12)
            ->modalHeading(fn (Order $record): string => __('admin.order.accept').' #'.$record->number)
            ->modalDescription(__('admin.order.accept_time_help'))
            ->modalSubmitActionLabel(__('admin.order.accept'))
            ->fillForm(fn (Order $record): array => ['minutes' => OrderTimes::acceptMinutes($record)])
            ->schema([
                TextInput::make('minutes')->label(__('admin.order.accept_minutes'))->integer()->step(OrderTimes::STEP)
                    ->minValue(0)->maxValue(OrderTimes::MAX)->suffix(__('admin.settings.min'))->required(),
            ])
            ->action(fn (Order $record, array $data) => self::move($record, OrderStatus::Confirmed, minutes: (int) $data['minutes']));
    }

    /** −5: the promised time moves 5 minutes sooner; the customer's page follows within seconds. */
    public static function sooner(): Action
    {
        return self::shift('sooner', -OrderTimes::STEP, Heroicon::OutlinedMinusCircle);
    }

    /** +5: the promised time moves 5 minutes later. */
    public static function later(): Action
    {
        return self::shift('later', OrderTimes::STEP, Heroicon::OutlinedPlusCircle);
    }

    private static function shift(string $name, int $change, Heroicon $icon): Action
    {
        return Action::make($name)
            ->label(__('admin.order.time_'.$name))
            ->icon($icon)
            ->color('gray')
            ->visible(fn (Order $record): bool => OrderTimes::canChange($record) && $record->promised_at !== null)
            ->authorize(fn (Order $record): bool => self::user()->can('work', $record))
            ->action(function (Order $record) use ($change): void {
                if ($record->shiftTime($change, self::user())) {
                    Notification::make()->success()->title(__('admin.order.time_moved', ['n' => $record->number, 't' => OrderTimes::clock($record->promised_at)]))->send();
                } else {
                    Notification::make()->danger()->title(__('admin.order.stale', ['n' => $record->number]))->send();
                }
            });
    }

    public static function advance(): Action
    {
        return Action::make('advance')
            ->label(fn (Order $record): string => __('admin.order.next.'.$record->status->next($record->channel)?->value))
            ->icon(Heroicon::OutlinedArrowLeftCircle)
            ->color('primary')
            ->visible(fn (Order $record): bool => $record->status !== OrderStatus::Pending && $record->status->next($record->channel) !== null)
            ->authorize(fn (Order $record): bool => self::user()->can('work', $record))
            ->action(fn (Order $record) => self::move($record, $record->status->next($record->channel)));
    }

    public static function cancel(): Action
    {
        return Action::make('cancel')
            ->label(__('admin.order.cancel'))
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->visible(fn (Order $record): bool => $record->status->isOpen())
            ->authorize(fn (Order $record): bool => self::user()->can('work', $record))
            ->modalHeading(fn (Order $record): string => __('admin.order.cancel').' #'.$record->number)
            ->schema([
                Textarea::make('reason')->label(__('admin.order.cancel_reason'))->required()->minLength(3)->maxLength(300),
            ])
            ->action(fn (Order $record, array $data) => self::move($record, OrderStatus::Cancelled, $data['reason']));
    }

    public static function confirmPayment(): Action
    {
        return Action::make('confirmPayment')
            ->label(__('admin.order.confirm_cliq'))
            ->icon(Heroicon::OutlinedBanknotes)
            ->color('success')
            ->visible(fn (Order $record): bool => $record->awaitsPaymentReview())
            ->authorize(fn (Order $record): bool => self::user()->can('work', $record))
            ->modalDescription(__('admin.order.confirm_cliq_help'))
            ->schema([
                TextInput::make('reference')->label(__('admin.order.payment_reference'))->required()->maxLength(60),
            ])
            ->action(function (Order $record, array $data): void {
                if (self::guard($record, fn () => $record->confirmPayment(self::user(), $data['reference']))) {
                    Notification::make()->success()->title(__('admin.order.cliq_confirmed', ['n' => $record->number]))->send();
                }
            });
    }

    public static function rejectPayment(): Action
    {
        return Action::make('rejectPayment')
            ->label(__('admin.order.reject_cliq'))
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->visible(fn (Order $record): bool => $record->awaitsPaymentReview())
            ->authorize(fn (Order $record): bool => self::user()->can('work', $record))
            ->modalDescription(__('admin.order.reject_cliq_help'))
            ->schema([
                Textarea::make('reason')->label(__('admin.order.payment_note'))->required()->minLength(3)->maxLength(300),
            ])
            ->action(function (Order $record, array $data): void {
                if (self::guard($record, fn () => $record->rejectPayment(self::user(), $data['reason']))) {
                    Notification::make()->warning()->title(__('admin.order.cliq_rejected', ['n' => $record->number]))->send();
                }
            });
    }

    public static function print(): Action
    {
        return Action::make('print')
            ->label(__('admin.order.print'))
            ->icon(Heroicon::OutlinedPrinter)
            ->color('gray')
            ->url(fn (Order $record): string => route('ops.print', $record), shouldOpenInNewTab: true);
    }

    private static function move(Order $record, OrderStatus $to, ?string $reason = null, ?int $minutes = null): void
    {
        if (! self::guard($record, fn () => $record->moveTo($to, self::user(), $reason, $minutes))) {
            return;
        }

        Notification::make()
            ->success()
            ->title($to === OrderStatus::Cancelled
                ? __('admin.order.cancelled', ['n' => $record->number])
                : __('admin.order.moved', ['n' => $record->number, 's' => $to->label()]))
            ->send();
    }

    /**
     * Another device may have moved the order first: then nothing changes and the page shows the fresh state.
     */
    private static function guard(Order $record, callable $change): bool
    {
        $record->refresh();

        try {
            $change();

            return true;
        } catch (InvalidArgumentException) {
            Notification::make()->danger()->title(__('admin.order.stale', ['n' => $record->number]))->send();

            return false;
        } finally {
            $record->unsetRelation('statusChanges');
        }
    }

    private static function user(): User
    {
        return auth()->user();
    }
}
