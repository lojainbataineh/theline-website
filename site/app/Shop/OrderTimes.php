<?php

namespace App\Shop;

use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Order times (protocol Step 10, item 12): how long an order takes, before and after it is placed, and the words the
 * customer reads on the order page.
 *
 * An order takes as long as its slowest item (an item without a time takes `shop.times.item_minutes`), plus the busy
 * shop's extra minutes (ShopStatus, the only busy mode). Delivery adds the driving time (Google Routes' answer, or the
 * distance × `shop.times.minutes_per_km`) and `shop.times.handover_minutes`. The team accepts with that number or
 * changes it with −5 / +5 (Order::moveTo, Order::shiftTime); the order keeps the time promised in `promised_at`.
 */
final class OrderTimes
{
    /** The −5 / +5 step of the team's buttons. */
    public const STEP = 5;

    /** The longest time the team may set, in minutes. */
    public const MAX = 240;

    public static function itemMinutes(?int $prepTimeMin): int
    {
        return $prepTimeMin ?? (int) config('shop.times.item_minutes', 5);
    }

    /**
     * The slowest item's minutes.
     *
     * @param  iterable<Product>  $products
     */
    public static function slowest(iterable $products): int
    {
        $slowest = 0;
        foreach ($products as $product) {
            $slowest = max($slowest, self::itemMinutes($product->prep_time_min));
        }

        return $slowest;
    }

    /**
     * The driving minutes: Google's answer when there is one, else the distance × minutes per km.
     */
    public static function driveMinutes(?float $km, ?int $googleMinutes = null): int
    {
        if ($googleMinutes !== null) {
            return max(1, $googleMinutes);
        }

        return (int) ceil(max(0.0, (float) $km) * (float) config('shop.times.minutes_per_km', 3));
    }

    /**
     * The minutes an order would take now.
     *
     * @param  iterable<Product>  $products
     * @param  array{km?: float|int|string|null, minutes?: int|null}|null  $address  delivery only
     * @return array{kitchen: int, busy: int, drive: int|null, handover: int, total: int}
     */
    public static function quote(iterable $products, OrderChannel|string $channel, ?array $address = null): array
    {
        $channel = $channel instanceof OrderChannel ? $channel : OrderChannel::tryFrom($channel);
        $kitchen = self::slowest($products);
        $busy = ShopStatus::current()->activeExtraMinutes();
        $drive = null;
        $handover = 0;

        if ($channel === OrderChannel::Delivery && $address !== null) {
            $drive = self::driveMinutes(isset($address['km']) ? (float) $address['km'] : null, isset($address['minutes']) ? (int) $address['minutes'] : null);
            $handover = (int) config('shop.times.handover_minutes', 5);
        }

        return [
            'kitchen' => $kitchen,
            'busy' => $busy,
            'drive' => $drive,
            'handover' => $handover,
            'total' => min(self::MAX, $kitchen + $busy + (int) $drive + $handover),
        ];
    }

    /** "9:45 م" / "9:45 pm", in the shop's time zone. */
    public static function clock(CarbonInterface $time, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $local = Carbon::instance($time)->timezone(config('app.timezone'));
        $mark = $local->hour < 12 ? __('orders.times.am', [], $locale) : __('orders.times.pm', [], $locale);

        return $local->format('g:i').' '.$mark;
    }

    /** Whole minutes left until the promised time, never below zero. */
    public static function minutesLeft(Order $order): ?int
    {
        if ($order->promised_at === null) {
            return null;
        }

        return max(0, (int) ceil(now()->diffInSeconds($order->promised_at, false) / 60));
    }

    /**
     * Past the promised time while the shop still works on it (a ready table or pickup order is never "late").
     */
    public static function isLate(Order $order): bool
    {
        if ($order->promised_at === null || ! in_array($order->status, [OrderStatus::Pending, OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::OnTheWay], true)) {
            return false;
        }

        return $order->promised_at->isPast();
    }

    /** The team may still move the time: accepted and not yet handed over. */
    public static function canChange(Order $order): bool
    {
        return in_array($order->status, [OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::OnTheWay], true)
            || ($order->status === OrderStatus::Ready && $order->channel === OrderChannel::Delivery);
    }

    /**
     * The minutes the team starts from when it accepts: what was worked out when the order was placed.
     */
    public static function acceptMinutes(Order $order): int
    {
        return (int) ($order->estimate_minutes ?? $order->prep_minutes ?? config('shop.times.item_minutes', 5));
    }

    /**
     * The top of the order page: a clock time or a short range, one friendly sentence, and the calm late note.
     *
     * @return array{when: ?string, line: string, late: bool}
     */
    public static function headline(Order $order, ?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $t = fn (string $key, array $replace = []): string => __('orders.times.'.$key, $replace, $locale);
        $channel = $order->channel->value;
        $late = self::isLate($order);
        $left = self::minutesLeft($order);
        $arrives = $order->channel === OrderChannel::Delivery;

        $when = null;
        if (! $late && $left !== null && in_array($order->status, [OrderStatus::Pending, OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::OnTheWay], true)) {
            $when = self::window($left, $order->promised_at, $arrives, $locale);
        }

        $line = match ($order->status) {
            OrderStatus::Pending => $t('line.pending'),
            OrderStatus::Confirmed => $t('line.confirmed'),
            OrderStatus::Processing => $t('line.processing'),
            OrderStatus::Ready => $t('line.ready_'.$channel),
            OrderStatus::OnTheWay => $t('line.on_the_way'),
            OrderStatus::Completed => $t('line.completed_'.$channel),
            OrderStatus::Cancelled => $t('line.cancelled'),
        };

        return ['when' => $when, 'line' => $line, 'late' => $late];
    }

    /**
     * "خلال 5–10 دقايق" up to 20 minutes away, else "جاهز تقريباً الساعة 9:45 م" ("يوصلك…" for delivery).
     */
    public static function window(int $left, ?CarbonInterface $at, bool $arrives, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        if ($left <= 20 || $at === null) {
            // 1–5 minutes left: "within 5"; 6–10: "5–10"; and so on, never more than the time promised.
            $low = intdiv(max(0, $left - 1), self::STEP) * self::STEP;

            return $low === 0
                ? __('orders.times.within_5', [], $locale)
                : __('orders.times.within', ['a' => $low, 'b' => $low + self::STEP], $locale);
        }

        return __($arrives ? 'orders.times.arrives_at' : 'orders.times.ready_at', ['t' => self::clock($at, $locale)], $locale);
    }

    /** The picture of the order's stage (site/public/images/stages), or null when none is there (the logo shows). */
    public static function stageImage(Order $order): ?string
    {
        return self::picture(self::stageName($order));
    }

    /** The stage's file name: received, preparing, ready, on-the-way, delivered, cancelled. */
    public static function stageName(Order $order): string
    {
        return match ($order->status) {
            OrderStatus::Pending => 'received',
            OrderStatus::Confirmed, OrderStatus::Processing => 'preparing',
            OrderStatus::Ready => 'ready',
            OrderStatus::OnTheWay => 'on-the-way',
            OrderStatus::Completed => 'delivered',
            OrderStatus::Cancelled => 'cancelled',
        };
    }

    /**
     * A step's words on the order page, worded per channel: "بنجيبلك طلبك عالطاولة", "جاهز للاستلام", "بالطريق".
     */
    public static function stepLabel(OrderStatus $step, OrderChannel $channel, ?string $locale = null): string
    {
        $key = in_array($step, [OrderStatus::Ready, OrderStatus::Completed], true) ? $step->value.'_'.$channel->value : $step->value;

        return __('orders.times.step.'.$key, [], $locale);
    }

    /** The step the promised time belongs to: arriving (Completed) for delivery, else Ready. */
    public static function promisedStep(Order $order): OrderStatus
    {
        return $order->channel === OrderChannel::Delivery ? OrderStatus::Completed : OrderStatus::Ready;
    }

    /** A stage picture by name: the first of .svg, .webp or .png in public/images/stages. */
    public static function picture(string $stage): ?string
    {
        foreach (['svg', 'webp', 'png'] as $ext) {
            if (is_file(public_path("images/stages/{$stage}.{$ext}"))) {
                return asset("images/stages/{$stage}.{$ext}");
            }
        }

        return null;
    }
}
