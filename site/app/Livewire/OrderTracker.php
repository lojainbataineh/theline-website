<?php

namespace App\Livewire;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Shop\CustomerSession;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * One order as its customer follows it: the success screen right after placing it, then its status steps, which
 * redraw when resources/js/orders-live.js reports a change (protocol Step 8). Only the customer who placed the order can open it.
 */
class OrderTracker extends Component
{
    public Order $order;

    public bool $justPlaced = false;

    public function mount(Order $order): void
    {
        abort_unless(CustomerSession::current()?->id === $order->customer_id, 404);

        $this->order = $order;
        $this->justPlaced = session('order_placed') === $order->reference;

        if ($this->justPlaced) {
            session()->forget('order_placed');
        }
    }

    /** orders-live.js saw a change for this order: render again with the fresh order. */
    #[On('order-changed')]
    public function refreshOrder(): void {}

    public function render(): View
    {
        $this->order->refresh()->load(['lines', 'statusChanges', 'salesUnit']);

        return view('livewire.order-tracker', [
            'steps' => OrderStatus::track($this->order->channel),
            'reached' => $this->order->statusChanges->pluck('created_at', 'to_status.value'),
        ])->extends('layouts.shop', ['title' => __('orders.order').' #'.$this->order->number, 'page' => 'orders'])->section('content');
    }
}
