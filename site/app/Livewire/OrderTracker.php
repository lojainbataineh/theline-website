<?php

namespace App\Livewire;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderRating;
use App\Shop\CustomerSession;
use App\Shop\OrderAgain;
use App\Shop\OrderTimes;
use App\Shop\Push\StaffPush;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\Rule;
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

    /** The rating form of a completed order (FEATURE-REVIEW item 4). */
    public int $stars = 0;

    /** @var list<string> */
    public array $reasons = [];

    public string $comment = '';

    /** The customer's own cancel, while the order is pending (FEATURE-REVIEW item 7). */
    public bool $cancelOpen = false;

    public string $cancelReason = '';

    public string $cancelNotice = '';

    public function cancel(): void
    {
        $this->validate(['cancelReason' => ['nullable', 'string', 'max:300']], [], ['cancelReason' => __('orders.cancel_self.reason')]);

        if (CustomerSession::current()?->id !== $this->order->customer_id) {
            return;
        }

        if ($this->order->cancelByCustomer($this->cancelReason)) {
            StaffPush::withdrawn($this->order);
            $this->cancelNotice = '';
        } else {
            // The shop accepted it a moment earlier: the order goes on.
            $this->cancelNotice = __('orders.cancel_self.too_late');
        }

        $this->reset('cancelOpen', 'cancelReason');
    }

    public function mount(Order $order): void
    {
        abort_unless(CustomerSession::current()?->id === $order->customer_id, 404);

        $this->order = $order;
        $this->justPlaced = session('order_placed') === $order->reference;

        if ($this->justPlaced) {
            session()->forget('order_placed');
        }
    }

    /** One rating per completed order, by its own customer; never edited afterwards. */
    public function rate(): void
    {
        $data = $this->validate([
            'stars' => ['required', 'integer', 'between:1,5'],
            'reasons' => ['array', 'max:'.count(OrderRating::REASONS)],
            'reasons.*' => [Rule::in(OrderRating::REASONS)],
            'comment' => ['nullable', 'string', 'max:500'],
        ], ['stars.between' => __('orders.rating.pick_stars'), 'stars.required' => __('orders.rating.pick_stars')], ['comment' => __('orders.rating.comment')]);

        $this->order->refresh();
        if (! $this->order->canBeRatedBy(CustomerSession::current())) {
            return;
        }

        try {
            $rating = $this->order->rating()->create([
                'customer_id' => $this->order->customer_id,
                'stars' => $data['stars'],
                'reasons' => array_values(array_unique($data['reasons'] ?? [])) ?: null,
                'comment' => filled($data['comment'] ?? null) ? trim($data['comment']) : null,
            ]);
            StaffPush::newRating($rating);
        } catch (UniqueConstraintViolationException) {
            // A second tab rated first: the one rating stands.
        }

        $this->reset('stars', 'reasons', 'comment');
    }

    /** "Order again": an ended order's items go back in the cart at today's prices; the customer checks out. */
    public function orderAgain(OrderAgain $orderAgain): void
    {
        $this->order->refresh();
        if (CustomerSession::current()?->id !== $this->order->customer_id || $this->order->status->isOpen()) {
            return;
        }

        $result = $orderAgain->fill($this->order->load('lines'));
        session()->flash('order_again', $result);
        $this->redirectRoute('checkout');
    }

    /** orders-live.js saw a change for this order: render again with the fresh order. */
    #[On('order-changed')]
    public function refreshOrder(): void {}

    public function render(): View
    {
        $this->order->refresh()->load(['lines', 'statusChanges', 'salesUnit', 'rating']);

        // The first time each status was reached (a time change repeats the status and is left out)
        $reached = $this->order->statusChanges->reject->isTimeChange()->unique(fn ($c) => $c->to_status->value)->pluck('created_at', 'to_status.value');

        return view('livewire.order-tracker', [
            'steps' => OrderStatus::track($this->order->channel),
            'reached' => $reached,
            'headline' => OrderTimes::headline($this->order),
            'stage' => OrderTimes::stageImage($this->order) ?? asset('images/brand-mark.png'),
            'stageName' => OrderTimes::stageName($this->order),
            'canRate' => $this->order->canBeRatedBy(CustomerSession::current()),
        ])->extends('layouts.shop', ['title' => __('orders.order').' #'.$this->order->number, 'page' => 'orders'])->section('content');
    }
}
