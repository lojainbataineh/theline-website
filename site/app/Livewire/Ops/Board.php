<?php

namespace App\Livewire\Ops;

use App\Enums\OrderStatus;
use App\Enums\ShopState;
use App\Models\Order;
use App\Models\User;
use App\Models\WaiterCall;
use App\Shop\LiveOrders;
use App\Shop\OrderTimes;
use App\Shop\ShopStatus;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * The shop team's live orders screen, as Baianati Platform's operations screen ("إدارة العمليات"): new orders arrive
 * with a loud bell, Accept sets Confirmed, Cancel asks a reason, status buttons move an order on, the "receiving
 * orders" switch closes ordering on the site, and waiter calls from table sessions show at the top.
 *
 * The board checks for changes every few seconds (config shop.orders.board_poll_seconds); a new order shows without a reload.
 * The dashboard app gets push notifications in a later step.
 */
class Board extends Component
{
    public ?int $detailsId = null;

    public ?int $cancelId = null;

    public string $cancelReason = '';

    public string $flash = '';

    /** The busy picker: open, and the extra minutes and duration chosen in it ('off' = until turned off). */
    public bool $busyOpen = false;

    public int $busyExtra = 20;

    public string $busyFor = '60';

    /**
     * The minutes each pending order will be accepted with, changed with −5 / +5 before accepting (protocol Step 10,
     * item 12). Missing = the minutes worked out when it was placed.
     *
     * @var array<int, int>
     */
    public array $acceptMinutes = [];

    public function accept(int $id): void
    {
        $order = Order::findOrFail($id);
        $this->move($id, OrderStatus::Confirmed, minutes: $this->acceptMinutes[$id] ?? OrderTimes::acceptMinutes($order));
        unset($this->acceptMinutes[$id]);
    }

    /** −5 / +5 on a pending order: the minutes it will be accepted with. */
    public function stepAccept(int $id, int $change): void
    {
        $this->staff();
        $order = Order::findOrFail($id);
        $current = $this->acceptMinutes[$id] ?? OrderTimes::acceptMinutes($order);
        $this->acceptMinutes[$id] = max(0, min(OrderTimes::MAX, $current + ($change > 0 ? OrderTimes::STEP : -OrderTimes::STEP)));
    }

    /** −5 / +5 on an accepted order: moves the promised time; the customer's page follows within seconds. */
    public function shiftTime(int $id, int $change): void
    {
        $order = Order::findOrFail($id);
        if (! $order->shiftTime($change > 0 ? OrderTimes::STEP : -OrderTimes::STEP, $this->staff())) {
            $this->flash = __('ops.stale', ['n' => $order->number]);
        }
    }

    /**
     * The order's next step: Processing, Ready, On the way (delivery only), Completed.
     */
    public function advance(int $id): void
    {
        $order = Order::findOrFail($id);
        $next = $order->status->next($order->channel);

        if ($next && $next !== OrderStatus::Confirmed) {
            $this->move($id, $next);
        }
    }

    public function openCancel(int $id): void
    {
        $this->staff();
        $this->resetValidation();
        $this->cancelReason = '';
        $this->cancelId = $id;
    }

    public function closeCancel(): void
    {
        $this->cancelId = null;
        $this->cancelReason = '';
    }

    public function confirmCancel(): void
    {
        $this->validate(['cancelReason' => ['required', 'string', 'min:3', 'max:300']], [], ['cancelReason' => __('ops.cancel_reason')]);

        $this->move((int) $this->cancelId, OrderStatus::Cancelled, trim($this->cancelReason));
        $this->closeCancel();
    }

    public function showDetails(int $id): void
    {
        $this->staff();
        $this->detailsId = $id;
    }

    public function closeDetails(): void
    {
        $this->detailsId = null;
    }

    public function setOpen(): void
    {
        ShopStatus::change(ShopState::Open, $this->staff(), 'ops');
        $this->busyOpen = false;
    }

    public function pause(): void
    {
        ShopStatus::change(ShopState::Paused, $this->staff(), 'ops');
        $this->busyOpen = false;
    }

    public function openBusy(): void
    {
        $this->staff();
        $current = ShopStatus::current();
        $this->busyExtra = $current->extraMinutes ?: 20;
        $this->busyOpen = true;
    }

    public function closeBusy(): void
    {
        $this->busyOpen = false;
    }

    public function saveBusy(): void
    {
        $user = $this->staff();
        $this->validate([
            'busyExtra' => ['required', 'integer', Rule::in(ShopStatus::EXTRA_MINUTES)],
            'busyFor' => ['required', Rule::in([...array_map('strval', ShopStatus::DURATIONS), 'off'])],
        ]);

        ShopStatus::change(ShopState::Busy, $user, 'ops', $this->busyExtra, $this->busyFor === 'off' ? null : (int) $this->busyFor);
        $this->busyOpen = false;
    }

    public function handleCall(int $id): void
    {
        $call = WaiterCall::find($id);

        if ($call) {
            LiveOrders::handleCall($call, $this->staff());
        }
    }

    #[Computed]
    public function details(): ?Order
    {
        return $this->detailsId
            ? Order::with(['lines', 'salesUnit', 'statusChanges.user'])->find($this->detailsId)
            : null;
    }

    public function render(): View
    {
        $this->staff();
        unset($this->details);

        ['pending' => $pending, 'working' => $working, 'calls' => $calls] = LiveOrders::now();
        $today = Order::where('created_at', '>=', now()->startOfDay())->where('status', OrderStatus::Completed);

        return view('livewire.ops.board', [
            'pending' => $pending,
            'working' => $working,
            'calls' => $calls,
            'status' => ShopStatus::current(),
            'completedToday' => (clone $today)->count(),
            'salesToday' => (float) (clone $today)->sum('total'),
            'ring' => $pending->count() + $calls->count(),
            'ringOrders' => $pending->count(),
            'ringCalls' => $calls->count(),
            'latestKey' => $pending->max('id').'-'.$calls->max('id'),
        ])->extends('layouts.ops', ['title' => __('ops.title')])->section('content');
    }

    private function move(int $id, OrderStatus $to, ?string $reason = null, ?int $minutes = null): void
    {
        $order = Order::findOrFail($id);

        try {
            $order->moveTo($to, $this->staff(), $reason, $minutes);
            $this->flash = '';
        } catch (InvalidArgumentException) {
            $this->flash = __('ops.stale', ['n' => $order->number]);
        }
    }

    private function staff(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->isStaff(), 403);

        return $user;
    }
}
