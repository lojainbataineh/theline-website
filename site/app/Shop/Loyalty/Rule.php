<?php

namespace App\Shop\Loyalty;

/**
 * The earning rule: "every [amount] JOD = [points] points", full steps only, per order (FEATURE-REVIEW item 13).
 * The values live in the shop settings (config('shop.loyalty'), App\Shop\ShopSettings). An order keeps the rule it was
 * placed under (orders.loyalty_rule), so a later change never touches old orders.
 */
final class Rule
{
    public function __construct(
        public readonly int $amountFils,
        public readonly int $points,
        public readonly bool $includeDelivery,
    ) {}

    public static function enabled(): bool
    {
        return (bool) config('shop.loyalty.enabled');
    }

    public static function current(): self
    {
        return new self(
            max(1, Fils::of(config('shop.loyalty.earn.amount'))),
            max(0, (int) config('shop.loyalty.earn.points')),
            (bool) config('shop.loyalty.include_delivery'),
        );
    }

    /**
     * @param  array{amount_fils?: int, points?: int, include_delivery?: bool}|null  $saved
     */
    public static function fromSnapshot(?array $saved): ?self
    {
        if (! $saved || ! isset($saved['amount_fils'], $saved['points'])) {
            return null;
        }

        return new self(max(1, (int) $saved['amount_fils']), (int) $saved['points'], (bool) ($saved['include_delivery'] ?? false));
    }

    /**
     * @return array{amount_fils: int, points: int, include_delivery: bool}
     */
    public function snapshot(): array
    {
        return ['amount_fils' => $this->amountFils, 'points' => $this->points, 'include_delivery' => $this->includeDelivery];
    }

    /** Points for an amount: full steps only (5 JOD = 1 point: 12.50 gives 2, 4.50 gives 0). */
    public function pointsFor(int $fils): int
    {
        return $fils <= 0 ? 0 : intdiv($fils, $this->amountFils) * $this->points;
    }

    public function amountJod(): float
    {
        return Fils::toJod($this->amountFils);
    }
}
