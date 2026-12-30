<?php

namespace App\Shop\Push;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\PushSubscription;
use App\Shop\OrderTimes;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The customer's order notifications (protocol Step 10, item 30): accepted with the time, ready (worded per channel),
 * cancelled by the shop with the reason, and a changed time. Sent after the response, so the team never waits for a
 * push service; a subscription the service reports gone (404 / 410) is deleted.
 */
class CustomerPush
{
    public const TYPES = ['accepted', 'ready', 'cancelled', 'time'];

    public function __construct(private WebPush $push) {}

    /** Called after the order moved: only the steps a customer is told about are sent. */
    public static function orderMoved(Order $order, OrderStatus $to): void
    {
        $type = match ($to) {
            OrderStatus::Confirmed => 'accepted',
            OrderStatus::Ready => 'ready',
            OrderStatus::Cancelled => 'cancelled',
            default => null,
        };

        if ($type) {
            self::later($order, $type);
        }
    }

    public static function timeChanged(Order $order): void
    {
        self::later($order, 'time');
    }

    private static function later(Order $order, string $type): void
    {
        if (! $order->customer_id || ! WebPush::configured()) {
            return;
        }

        $id = $order->id;
        dispatch(fn (CustomerPush $push) => $push->send($id, $type))->afterResponse();
    }

    /** Sends one notification to every browser of the order's customer; returns how many took it. */
    public function send(int $orderId, string $type): int
    {
        $order = Order::with('statusChanges')->find($orderId);
        if (! $order || ! $order->customer_id) {
            return 0;
        }

        $sent = 0;
        foreach (PushSubscription::where('customer_id', $order->customer_id)->get() as $subscription) {
            [$title, $body] = $this->text($order, $type, $subscription->locale);
            $payload = json_encode([
                'title' => $title,
                'body' => $body,
                'url' => route('orders.show', $order),
                'tag' => 'order-'.$order->reference,
                'type' => $type,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            try {
                $status = $this->push->send($subscription->forSending(), $payload, topic: 'order'.$order->number);
            } catch (Throwable $e) {
                Log::warning('Web Push failed', ['order' => $order->number, 'error' => $e->getMessage()]);

                continue;
            }

            if (in_array($status, [404, 410], true)) {
                $subscription->delete();
            } elseif ($status >= 200 && $status < 300) {
                $subscription->update(['last_sent_at' => now()]);
                $sent++;
            } else {
                Log::warning('Web Push refused', ['order' => $order->number, 'status' => $status]);
            }
        }

        return $sent;
    }

    /** @return array{0: string, 1: string} */
    public function text(Order $order, string $type, string $locale): array
    {
        $number = $order->number;
        $clock = $order->promised_at ? OrderTimes::clock($order->promised_at, $locale) : null;

        return match ($type) {
            'accepted' => [
                __('customer_push.accepted.title', ['n' => $number], $locale),
                $clock ? __('customer_push.accepted.body', ['t' => $clock], $locale) : __('customer_push.accepted.body_plain', [], $locale),
            ],
            'ready' => [
                __('customer_push.ready.title', ['n' => $number], $locale),
                __('customer_push.ready.'.$order->channel->value, [], $locale),
            ],
            'cancelled' => [
                __('customer_push.cancelled.title', ['n' => $number], $locale),
                filled($reason = $order->cancelReason())
                    ? __('customer_push.cancelled.body', ['reason' => $reason], $locale)
                    : __('customer_push.cancelled.body_plain', [], $locale),
            ],
            default => [
                __('customer_push.time.title', ['n' => $number], $locale),
                __('customer_push.time.body', ['t' => (string) $clock], $locale),
            ],
        };
    }
}
