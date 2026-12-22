<?php

namespace App\Livewire\Ops;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use App\Models\WaiterCall;
use App\Shop\LiveOrders;
use App\Shop\ShopSettings;
use Illuminate\Contracts\View\View;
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

    public function accept(int $id): void
    {
        $this->move($id, OrderStatus::Confirmed);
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

    public function toggleReceiving(): void
    {
        $this->staff();
        ShopSettings::set(ShopSettings::RECEIVING_ORDERS, ! ShopSettings::receivingOrders());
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
            'receiving' => ShopSettings::receivingOrders(),
            'completedToday' => (clone $today)->count(),
            'salesToday' => (float) (clone $today)->sum('total'),
            'ring' => $pending->count() + $calls->count(),
            'latestKey' => $pending->max('id').'-'.$calls->max('id'),
        ])->extends('layouts.ops', ['title' => __('ops.title')])->section('content');
    }

    private function move(int $id, OrderStatus $to, ?string $reason = null): void
    {
        $order = Order::findOrFail($id);

        try {
            $order->moveTo($to, $this->staff(), $reason);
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
