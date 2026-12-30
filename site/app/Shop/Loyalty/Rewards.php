<?php

namespace App\Shop\Loyalty;

use App\Enums\RewardType;
use App\Models\Customer;
use App\Models\LoyaltyReward;
use App\Models\OptionValue;
use App\Shop\CartLine;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Which rewards a customer can take on an order, and the order's quote (money and points) with or without one.
 * Everything is worked out here, on the server, from the cart and the catalogue: points or prices sent by the browser
 * or the app are never used.
 */
final class Rewards
{
    /**
     * Every offered reward with whether this customer can take it on this order, and why not.
     *
     * @param  Collection<int, CartLine>  $lines
     * @return Collection<int, array{reward: LoyaltyReward, usable: bool, why: string|null}>
     */
    public static function options(?Customer $customer, Collection $lines, string $channel, ?float $fee): Collection
    {
        if (! Redeem::rewardsEnabled() || ! $customer) {
            return collect();
        }

        $balance = Points::balance($customer);

        return LoyaltyReward::query()->offered()->with('product')->get()
            // Free delivery is offered on a delivery order only (and never while delivery is off: the offered scope)
            ->filter(fn (LoyaltyReward $reward): bool => $reward->type !== RewardType::FreeDelivery || $channel === 'delivery')
            ->map(function (LoyaltyReward $reward) use ($customer, $lines, $channel, $fee, $balance): array {
                $why = self::whyNot($reward, $customer, $lines, $channel, $fee, $balance);

                return ['reward' => $reward, 'usable' => $why === null, 'why' => $why];
            })
            ->values();
    }

    /**
     * Why this customer cannot take the reward on this order, or null when they can.
     *
     * @param  Collection<int, CartLine>  $lines
     */
    public static function whyNot(LoyaltyReward $reward, Customer $customer, Collection $lines, string $channel, ?float $fee, ?int $balance = null): ?string
    {
        $balance ??= Points::balance($customer);

        if (! $reward->active || $reward->ended()) {
            return __('loyalty.why.ended');
        }
        if ($balance < $reward->points) {
            return __('loyalty.why.points', ['n' => $reward->points - $balance]);
        }
        if ($reward->per_customer_limit !== null && $reward->timesTakenBy($customer) >= $reward->per_customer_limit) {
            return __('loyalty.why.limit');
        }

        return match ($reward->type) {
            RewardType::Discount => (int) $reward->discount_fils > 0 ? null : __('loyalty.why.ended'),
            RewardType::FreeDelivery => ! config('shop.delivery.enabled') || $channel !== 'delivery' || ! $fee ? __('loyalty.why.delivery') : null,
            RewardType::FreeItem => self::freeItemProblem($reward, $lines),
        };
    }

    /**
     * The order's money and points. A chosen reward is checked again here; $valueIds are the free item's options.
     * $redeem is the customer's points choice (Redeem::apply); a reward and points cannot both be used.
     *
     * @param  Collection<int, CartLine>  $lines
     * @param  list<int|string>  $valueIds
     * @param  array{points?: int|null, step?: int|null}|null  $redeem
     */
    public static function quote(?Customer $customer, Collection $lines, string $channel, float $fee, float $personFee, ?LoyaltyReward $reward = null, array $valueIds = [], ?array $redeem = null): Quote
    {
        $subtotal = (int) $lines->sum(fn (CartLine $line): int => Fils::of($line->unitPrice()) * $line->qty);
        $feeFils = Fils::of($fee);
        $personFeeFils = Fils::of($personFee);
        $rule = Rule::enabled() ? Rule::current() : null;
        $itemDiscount = 0;
        $feeDiscount = 0;
        $rewardValue = 0;
        $freeItem = null;

        if ($reward && $redeem !== null) {
            throw ValidationException::withMessages(['points' => __('loyalty.redeem.one_only')]);
        }
        if ($reward && ! Redeem::rewardsEnabled()) {
            throw ValidationException::withMessages(['reward' => __('loyalty.why.ended')]);
        }

        if ($reward && $rule) {
            if (! $customer) {
                throw ValidationException::withMessages(['reward' => __('loyalty.sign_in')]);
            }
            if ($why = self::whyNot($reward, $customer, $lines, $channel, $fee)) {
                throw ValidationException::withMessages(['reward' => $why]);
            }

            switch ($reward->type) {
                case RewardType::Discount:
                    // Never below zero and no cash back
                    $itemDiscount = $rewardValue = min((int) $reward->discount_fils, $subtotal);
                    break;
                case RewardType::FreeDelivery:
                    $feeDiscount = $rewardValue = $feeFils;
                    break;
                case RewardType::FreeItem:
                    $values = self::freeItemValues($reward, $valueIds);
                    $rewardValue = Fils::of($reward->product->unitPrice()) + (int) $values->sum(fn (OptionValue $value): int => Fils::of($value->price));
                    $freeItem = ['product' => $reward->product, 'values' => $values, 'value_fils' => $rewardValue];
                    break;
            }
        } else {
            $reward = null;
        }

        // Points used as a discount: items only, never a fee (Redeem)
        $used = null;
        $redeemRule = null;
        if ($redeem !== null) {
            if (! Redeem::enabled()) {
                throw ValidationException::withMessages(['points' => __('loyalty.redeem.off')]);
            }
            if (! $customer) {
                throw ValidationException::withMessages(['points' => __('loyalty.sign_in')]);
            }
            $redeemRule = Redeem::current();
            $used = $redeemRule->apply(Points::balance($customer), $subtotal - $itemDiscount, $redeem);
        }
        $redeemDiscount = $used ? min($used['discount_fils'], max(0, $subtotal - $itemDiscount)) : 0;

        $base = $subtotal - $itemDiscount - $redeemDiscount + ($rule?->includeDelivery ? $feeFils - $feeDiscount : 0);

        return new Quote(
            subtotalFils: $subtotal,
            itemDiscountFils: $itemDiscount,
            feeFils: $feeFils,
            feeDiscountFils: $feeDiscount,
            personFeeFils: $personFeeFils,
            rule: $rule,
            points: $rule ? $rule->pointsFor($base) : 0,
            reward: $reward,
            rewardPoints: $reward ? $reward->points : 0,
            rewardValueFils: $rewardValue,
            freeItem: $freeItem,
            redeemPoints: $used ? $used['points'] : 0,
            redeemDiscountFils: $redeemDiscount,
            redeem: $used ? $redeemRule->snapshot($used['step']) : null,
        );
    }

    /**
     * The free item's choices: only its required option groups are asked (sugar level, milk, size…), one value each
     * for a single-choice group. Optional extras are not part of a free item.
     *
     * @param  list<int|string>  $valueIds
     * @return Collection<int, OptionValue>
     */
    public static function freeItemValues(LoyaltyReward $reward, array $valueIds): Collection
    {
        $product = $reward->product->loadMissing('optionGroups.values');
        $valueIds = array_values(array_unique(array_map('intval', $valueIds)));
        $chosen = collect();

        foreach ($product->optionGroups->where('required', true) as $group) {
            $picked = $group->values->whereIn('id', $valueIds);

            if ($picked->isEmpty()) {
                throw ValidationException::withMessages(["rewardOptions.{$group->id}" => __('shop.required_err')]);
            }
            if ($group->isSingleChoice() && $picked->count() > 1) {
                throw ValidationException::withMessages(["rewardOptions.{$group->id}" => __('shop.one_choice')]);
            }

            $chosen = $chosen->merge($picked);
        }

        if ($chosen->count() !== count($valueIds)) {
            throw ValidationException::withMessages(['rewardOptions' => __('shop.bad_option')]);
        }

        return $chosen->values();
    }

    /**
     * A free item must be available, listed on the menu, and have stock left beside what is in the cart.
     *
     * @param  Collection<int, CartLine>  $lines
     */
    private static function freeItemProblem(LoyaltyReward $reward, Collection $lines): ?string
    {
        $product = $reward->product;

        if (! $product || ! $product->isOrderable() || ! $product->listed_on_menu) {
            return __('loyalty.why.item');
        }

        $limit = $product->stockLimit();
        $inCart = (int) $lines->filter(fn (CartLine $line): bool => $line->product->id === $product->id)->sum('qty');

        return $limit !== null && $inCart + 1 > $limit ? __('loyalty.why.item') : null;
    }
}
