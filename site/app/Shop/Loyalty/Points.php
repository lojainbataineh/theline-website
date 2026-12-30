<?php

namespace App\Shop\Loyalty;

use App\Enums\LoyaltyEntryType;
use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\LoyaltyEntry;
use App\Models\LoyaltyReward;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The points record (FEATURE-REVIEW item 13). Every earn, reserve, spend, release, reverse and manual change is its
 * own row in loyalty_entries; a customer's balance is the sum of their rows and is never written anywhere.
 *
 * - Two orders at once: anything that takes points locks the customer's row first, then reads the balance.
 * - A repeated request: every row has a unique key (for example "earn:order:12"), so the same event is recorded once.
 * - An order's points are pending until it is completed, then earned. A cancelled order earns nothing; a completed
 *   order that is cancelled later gives its points back once. A reward's points are reserved when the order is
 *   saved, spent when it is completed and released once if it is cancelled.
 */
final class Points
{
    public static function balance(Customer|int $customer): int
    {
        return (int) LoyaltyEntry::where('customer_id', $customer instanceof Customer ? $customer->id : $customer)->sum('points');
    }

    /** Points of the customer's orders that are not completed or cancelled yet. */
    public static function pending(Customer $customer): int
    {
        return (int) Order::where('customer_id', $customer->id)
            ->whereNotIn('status', [OrderStatus::Completed, OrderStatus::Cancelled])
            ->sum('loyalty_points');
    }

    /**
     * The cheapest offered reward the balance has not reached yet, with the points still needed.
     *
     * @return array{reward: LoyaltyReward, left: int}|null
     */
    public static function nextReward(int $balance): ?array
    {
        $reward = LoyaltyReward::query()->offered()->where('points', '>', $balance)->reorder()->orderBy('points')->orderBy('sort')->first();

        return $reward ? ['reward' => $reward, 'left' => $reward->points - $balance] : null;
    }

    /**
     * Holds a reward's points for a new order. Must run inside the order's transaction: the customer's row is locked,
     * so two orders placed at the same moment cannot spend the same points.
     */
    public static function reserve(Order $order, int $points): void
    {
        if ($points <= 0) {
            return;
        }

        Customer::whereKey($order->customer_id)->lockForUpdate()->first();

        // A repeated request for the same order holds its points once
        if (self::has("reserve:order:{$order->id}")) {
            return;
        }

        if (self::balance($order->customer_id) < $points) {
            throw ValidationException::withMessages(['reward' => __('loyalty.not_enough')]);
        }

        self::record($order->customer_id, LoyaltyEntryType::Reserve, -$points, "reserve:order:{$order->id}", $order->id);
    }

    /**
     * Called by Order::moveTo inside its transaction, after the order's row was locked and moved.
     */
    public static function orderMoved(Order $order, OrderStatus $from, OrderStatus $to): void
    {
        if (! $order->customer_id) {
            return;
        }

        if ($to === OrderStatus::Completed) {
            if ((int) $order->loyalty_points > 0) {
                self::record($order->customer_id, LoyaltyEntryType::Earn, (int) $order->loyalty_points, "earn:order:{$order->id}", $order->id);
            }
            if (self::heldBy($order) > 0 && self::has("reserve:order:{$order->id}")) {
                self::record($order->customer_id, LoyaltyEntryType::Spend, 0, "spend:order:{$order->id}", $order->id);
            }
        }

        if ($to === OrderStatus::Cancelled) {
            // Held points come back once, also when the order is cancelled after completion (they were spent)
            if (self::heldBy($order) > 0 && self::has("reserve:order:{$order->id}")) {
                self::record($order->customer_id, LoyaltyEntryType::Release, self::heldBy($order), "release:order:{$order->id}", $order->id);
            }
            $earned = LoyaltyEntry::where('key', "earn:order:{$order->id}")->value('points');
            if ($from === OrderStatus::Completed && $earned) {
                self::record($order->customer_id, LoyaltyEntryType::Reverse, -$earned, "reverse:order:{$order->id}", $order->id);
            }
        }
    }

    /**
     * A manual change by an owner with the loyalty permission. The reason is required; the balance never goes below
     * zero. $key makes a repeated request (a double tap, a retry) count once.
     */
    public static function adjust(Customer $customer, int $points, string $reason, User $by, string $key): LoyaltyEntry
    {
        if ($points === 0 || blank($reason)) {
            throw ValidationException::withMessages(['points' => __('loyalty.adjust_invalid')]);
        }

        return DB::transaction(function () use ($customer, $points, $reason, $by, $key): LoyaltyEntry {
            Customer::whereKey($customer->id)->lockForUpdate()->first();

            $existing = LoyaltyEntry::where('key', 'adjust:'.$key)->first();
            if ($existing) {
                return $existing;
            }

            if ($points < 0 && self::balance($customer) + $points < 0) {
                throw ValidationException::withMessages(['points' => __('loyalty.below_zero', ['n' => self::balance($customer)])]);
            }

            return self::record($customer->id, LoyaltyEntryType::Adjust, $points, 'adjust:'.$key, null, trim($reason), $by->id);
        });
    }

    /** Points the order took from the balance: its reward's or its points discount's (one per order). */
    public static function heldBy(Order $order): int
    {
        return (int) $order->reward_points + (int) $order->points_redeemed;
    }

    private static function has(string $key): bool
    {
        return LoyaltyEntry::where('key', $key)->exists();
    }

    private static function record(int $customerId, LoyaltyEntryType $type, int $points, string $key, ?int $orderId = null, ?string $reason = null, ?int $userId = null): LoyaltyEntry
    {
        return LoyaltyEntry::createOrFirst(['key' => $key], [
            'customer_id' => $customerId,
            'order_id' => $orderId,
            'type' => $type,
            'points' => $points,
            'reason' => $reason,
            'user_id' => $userId,
        ]);
    }
}
