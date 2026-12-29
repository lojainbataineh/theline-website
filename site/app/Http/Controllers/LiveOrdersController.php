<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Shop\CustomerSession;
use App\Shop\Loyalty\Rule;
use Illuminate\Http\JsonResponse;

/**
 * The signed-in customer's live order status, polled by resources/js/orders-live.js from every page (protocol
 * Step 8): open orders, and orders that ended in the last 30 minutes, so the last change still shows.
 * "stamp" changes whenever anything the customer sees changes: status, payment review, cancel reason.
 */
class LiveOrdersController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $customer = CustomerSession::current();

        if (! $customer) {
            return response()->json(['orders' => [], 'poll_seconds' => null]);
        }

        $orders = Order::query()
            ->where('customer_id', $customer->id)
            ->where(fn ($q) => $q
                ->whereIn('status', array_map(fn (OrderStatus $s) => $s->value, array_filter(OrderStatus::cases(), fn (OrderStatus $s) => $s->isOpen())))
                ->orWhere('updated_at', '>=', now()->subMinutes(30)))
            ->with('statusChanges')
            ->latest('id')
            ->limit(10)
            ->get();

        $data = $orders->map(fn (Order $o) => [
            'reference' => $o->reference,
            'number' => $o->number,
            'status' => $o->status->value,
            'status_label' => $o->status->label(),
            'status_icon' => $o->status->icon(),
            'open' => $o->status->isOpen(),
            'payment_status' => $o->payment_status->value,
            'payment_label' => $o->payment_status->label(),
            'cancel_reason' => $o->cancelReason(),
            // A completed order's toast mentions the points added (FEATURE-REVIEW item 13); null when none or off
            'points_added' => Rule::enabled() && $o->status === OrderStatus::Completed && (int) $o->loyalty_points > 0
                ? __('loyalty.toast_added', ['n' => (int) $o->loyalty_points]) : null,
            'url' => route('orders.show', $o),
            'stamp' => implode('|', [$o->status->value, $o->payment_status->value, $o->statusChanges->count(), $o->updated_at?->timestamp]),
        ])->values();

        return response()->json([
            'orders' => $data,
            // Keep asking while an order is open; the page stops when this is null.
            'poll_seconds' => $data->contains('open', true) ? (int) config('shop.orders.live_poll_seconds', 4) : null,
        ])->header('Cache-Control', 'no-store');
    }
}
