<?php

namespace App\Shop\Loyalty;

use App\Models\LoyaltyReward;
use App\Models\OptionValue;
use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * An order's money and points as the server works them out (FEATURE-REVIEW item 13), in whole fils.
 *
 * - The items are paid at their offer price; a JOD reward comes off the items only, never below zero, never the
 *   per-person fee or the delivery fee. Free delivery takes the delivery fee off. A free item is a line at 0.00.
 * - Points count on the items paid after offers and the reward, plus the delivery fee left to pay when the shop
 *   includes it; never the per-person fee.
 * - «تبديل النقاط»: points used as a discount come off the items only (never a fee), never below zero; new points
 *   count on what is left to pay for the items. One points discount or one reward per order.
 */
final class Quote
{
    /**
     * @param  array{product: Product, values: Collection<int, OptionValue>, value_fils: int}|null  $freeItem
     */
    public function __construct(
        public readonly int $subtotalFils,
        public readonly int $itemDiscountFils,
        public readonly int $feeFils,
        public readonly int $feeDiscountFils,
        public readonly int $personFeeFils,
        public readonly ?Rule $rule,
        public readonly int $points,
        public readonly ?LoyaltyReward $reward = null,
        public readonly int $rewardPoints = 0,
        public readonly int $rewardValueFils = 0,
        public readonly ?array $freeItem = null,
        public readonly int $redeemPoints = 0,
        public readonly int $redeemDiscountFils = 0,
        public readonly ?array $redeem = null,
    ) {}

    /** Points the order takes from the balance: the reward's or the points discount's. */
    public function pointsUsed(): int
    {
        return $this->rewardPoints + $this->redeemPoints;
    }

    /** The money discount on the order: the JOD reward on the items, free delivery and the points discount. */
    public function discountFils(): int
    {
        return $this->itemDiscountFils + $this->feeDiscountFils + $this->redeemDiscountFils;
    }

    public function totalFils(): int
    {
        return max(0, $this->subtotalFils - $this->itemDiscountFils - $this->redeemDiscountFils + $this->feeFils - $this->feeDiscountFils + $this->personFeeFils);
    }

    public function discount(): float
    {
        return Fils::toJod($this->discountFils());
    }

    public function total(): float
    {
        return Fils::toJod($this->totalFils());
    }
}
