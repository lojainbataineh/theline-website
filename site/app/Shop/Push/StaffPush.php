<?php

namespace App\Shop\Push;

use App\Models\DeviceToken;
use App\Models\Order;
use App\Models\WaiterCall;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Pushes to every team device: a new order and a waiter call. Sent after the response, so the customer never
 * waits for Firebase. On Android they use the app's own channel with the loud The Line alarm.
 */
class StaffPush
{
    public function __construct(private FcmClient $fcm) {}

    public static function newOrder(Order $order): void
    {
        dispatch(fn (StaffPush $push) => $push->sendNewOrder($order->id))->afterResponse();
    }

    public static function waiterCall(WaiterCall $call): void
    {
        dispatch(fn (StaffPush $push) => $push->sendWaiterCall($call->id))->afterResponse();
    }

    public function sendNewOrder(int $orderId): int
    {
        $order = Order::with('salesUnit')->find($orderId);

        if (! $order) {
            return 0;
        }

        return $this->toTeam(
            type: 'new_order',
            data: ['order' => $order->reference, 'number' => (string) $order->number],
            text: fn (string $locale): array => [
                __('app_push.new_order.title', ['n' => $this->orderNumber($order->number, $locale)], $locale),
                __('app_push.new_order.body', [
                    'place' => $order->placeLabel($locale) ?: $order->channel->label($locale),
                    'name' => $order->customer_name,
                    'total' => number_format((float) $order->total, 2),
                ], $locale),
            ],
        );
    }

    public function sendWaiterCall(int $callId): int
    {
        $call = WaiterCall::with('salesUnit')->find($callId);

        if (! $call) {
            return 0;
        }

        return $this->toTeam(
            type: 'waiter_call',
            data: ['call' => (string) $call->id],
            text: fn (string $locale): array => [
                __('app_push.waiter_call.title', [], $locale),
                trim(($call->salesUnit?->label($locale) ?? '').($call->note ? ' — '.$call->note : '')),
            ],
        );
    }

    /**
     * @param  array<string, string>  $data
     * @param  callable(string): array{0: string, 1: string}  $text
     * @return int Devices the push reached
     */
    private function toTeam(string $type, array $data, callable $text): int
    {
        if (! $this->fcm->enabled()) {
            return 0;
        }

        $sent = 0;
        $devices = DeviceToken::with('user')->whereHas('user', fn ($query) => $query->whereNotNull('role'))->get();

        foreach ($devices as $device) {
            [$title, $body] = $text($device->user->locale === 'en' ? 'en' : 'ar');

            try {
                $response = $this->fcm->send($device->token, [
                    'data' => ['type' => $type] + $data,
                    'notification' => ['title' => $title, 'body' => $body],
                    'android' => [
                        'priority' => 'HIGH',
                        'ttl' => '600s',
                        'notification' => [
                            'channel_id' => config('services.fcm.android_channel'),
                            'sound' => config('services.fcm.sound'),
                            'notification_priority' => 'PRIORITY_MAX',
                            'visibility' => 'PUBLIC',
                            'default_vibrate_timings' => true,
                            'tag' => $type.':'.implode(':', $data),
                        ],
                    ],
                ]);
            } catch (Throwable $e) {
                Log::warning('Push to a team device failed: '.$e->getMessage());

                continue;
            }

            if ($response->successful()) {
                $sent++;
            } elseif (FcmClient::tokenIsDead($response)) {
                $device->delete();
            } else {
                Log::warning('Push to a team device was refused', ['status' => $response->status(), 'error' => $response->json('error.message')]);
            }
        }

        return $sent;
    }

    /**
     * "#1003" for a push title. In Arabic it is wrapped in a left-to-right isolate,
     * so the "#" stays in front of the number in a right-to-left title.
     */
    private function orderNumber(int|string $number, string $locale): string
    {
        return $locale === 'ar' ? "\u{2066}#{$number}\u{2069}" : "#{$number}";
    }
}
