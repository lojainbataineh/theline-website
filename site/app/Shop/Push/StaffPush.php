<?php

namespace App\Shop\Push;

use App\Enums\UserRole;
use App\Models\ContactMessage;
use App\Models\DeviceToken;
use App\Models\Order;
use App\Models\OrderRating;
use App\Models\WaiterCall;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Pushes to every team device: a new order and a waiter call; and to the owners' devices only: a customer's new
 * message and a new rating (the short inbox sound; staff never get these). Sent after the response, so the customer never
 * waits for Firebase. They carry data only (type, title, body, channel and the ids): the app shows the notification
 * itself, on the channel of its type (the alarm for orders, the chime for calls), each in a group of its own.
 * Never send a Firebase "notification" payload: Android 16 mutes such notifications from the second on (protocol Step 8).
 */
class StaffPush
{
    public function __construct(private FcmClient $fcm) {}

    public static function newOrder(Order $order): void
    {
        dispatch(fn (StaffPush $push) => $push->sendNewOrder($order->id))->afterResponse();
    }

    /** A customer withdrew an order before it was accepted: a quiet notice that takes the place of its loud alert. */
    public static function withdrawn(Order $order): void
    {
        dispatch(fn (StaffPush $push) => $push->sendWithdrawn($order->id))->afterResponse();
    }

    public function sendWithdrawn(int $orderId): int
    {
        $order = Order::find($orderId);

        if (! $order) {
            return 0;
        }

        return $this->toTeam(
            type: 'order_withdrawn',
            data: ['order' => $order->reference, 'number' => (string) $order->number],
            text: fn (string $locale): array => [
                __('app_push.order_withdrawn.title', ['n' => $this->orderNumber($order->number, $locale)], $locale),
                (string) $order->customer_name,
            ],
        );
    }

    public static function waiterCall(WaiterCall $call): void
    {
        dispatch(fn (StaffPush $push) => $push->sendWaiterCall($call->id))->afterResponse();
    }

    /** A customer's message from the contact page: owners only, the short inbox sound. */
    public static function newMessage(ContactMessage $message): void
    {
        dispatch(fn (StaffPush $push) => $push->sendNewMessage($message->id))->afterResponse();
    }

    /** A customer rated an order: owners only, the short inbox sound. */
    public static function newRating(OrderRating $rating): void
    {
        dispatch(fn (StaffPush $push) => $push->sendNewRating($rating->id))->afterResponse();
    }

    public function sendNewMessage(int $messageId): int
    {
        $message = ContactMessage::find($messageId);

        if (! $message) {
            return 0;
        }

        return $this->toTeam(
            type: 'new_message',
            data: ['message' => (string) $message->id],
            text: fn (string $locale): array => [
                __('app_push.new_message.title', ['name' => $message->first_name], $locale),
                Str::limit(trim((string) preg_replace('/\s+/u', ' ', $message->message)), 120),
            ],
            ownersOnly: true,
        );
    }

    public function sendNewRating(int $ratingId): int
    {
        $rating = OrderRating::with('order')->find($ratingId);

        if (! $rating) {
            return 0;
        }

        return $this->toTeam(
            type: 'new_rating',
            data: ['rating' => (string) $rating->id],
            text: fn (string $locale): array => [
                __('app_push.new_rating.title', ['stars' => str_repeat('★', $rating->stars)], $locale),
                trim(implode(' · ', array_filter([
                    $rating->order ? $this->orderNumber($rating->order->number, $locale) : null,
                    $rating->order?->customer_name,
                    filled($rating->comment) ? Str::limit($rating->comment, 100) : null,
                ]))),
            ],
            ownersOnly: true,
        );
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
     * @param  bool  $ownersOnly  the owners' devices only (messages and ratings are the owner's sections)
     * @return int Devices the push reached
     */
    private function toTeam(string $type, array $data, callable $text, bool $ownersOnly = false): int
    {
        if (! $this->fcm->enabled()) {
            return 0;
        }

        $sent = 0;
        $devices = DeviceToken::with('user')->whereHas('user', fn ($query) => $ownersOnly
            ? $query->where('role', UserRole::Owner->value)
            : $query->whereNotNull('role'))->get();

        foreach ($devices as $device) {
            [$title, $body] = $text($device->user->locale === 'en' ? 'en' : 'ar');

            try {
                $response = $this->fcm->send($device->token, [
                    'data' => ['type' => $type] + $data + [
                        'title' => $title,
                        'body' => $body,
                        'channel' => (string) config('services.fcm.channels.'.$type, config('services.fcm.android_channel')),
                    ],
                    'android' => ['priority' => 'HIGH', 'ttl' => '600s'],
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
