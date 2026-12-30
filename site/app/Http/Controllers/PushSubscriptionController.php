<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\PushSubscription;
use App\Shop\CustomerSession;
use App\Shop\Push\WebPush;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * A customer's browser asks for order notifications (protocol Step 10, item 30). Only from the page of their own open
 * order (the browser asks for permission there, never on the first visit), and only for a known push service.
 */
class PushSubscriptionController extends Controller
{
    public function store(Request $request, Order $order): JsonResponse
    {
        $customer = CustomerSession::current();
        abort_unless($customer && $customer->id === $order->customer_id, 404);

        if (! WebPush::configured()) {
            return response()->json(['message' => __('customer_push.card_failed')], 503);
        }
        if (! $order->status->isOpen()) {
            return response()->json(['message' => __('customer_push.refused_order')], 422);
        }

        $data = $request->validate([
            'endpoint' => ['required', 'string', 'url:https', 'max:1000'],
            'keys.p256dh' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{80,100}$/'],
            'keys.auth' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{16,30}$/'],
        ]);

        if (! WebPush::knownEndpoint($data['endpoint'])) {
            return response()->json(['message' => __('customer_push.refused_host'), 'errors' => ['endpoint' => [__('customer_push.refused_host')]]], 422);
        }
        if (strlen(WebPush::unb64($data['keys']['p256dh'])) !== 65 || strlen(WebPush::unb64($data['keys']['auth'])) !== 16) {
            return response()->json(['message' => __('customer_push.card_failed'), 'errors' => ['keys' => [__('customer_push.card_failed')]]], 422);
        }

        // One row per browser: the same browser signing in as someone else moves to that customer
        PushSubscription::updateOrCreate(
            ['endpoint_hash' => hash('sha256', $data['endpoint'])],
            [
                'customer_id' => $customer->id,
                'endpoint' => $data['endpoint'],
                'p256dh' => $data['keys']['p256dh'],
                'auth' => $data['keys']['auth'],
                'locale' => app()->getLocale() === 'en' ? 'en' : 'ar',
            ],
        );

        return response()->json(['message' => __('customer_push.card_done')], 201);
    }
}
