<?php

namespace App\Shop\Loyalty;

use App\Shop\Money;
use Illuminate\Validation\ValidationException;

/**
 * «تبديل النقاط»: points become a discount on the items of an order, never cash. Two ways, chosen by the admin:
 *
 * - value: every [points] points = [fils] off. The customer uses all their points or a number they pick; only whole
 *   groups count, and only as many as the items (and the share limit) can take, so unused points stay in the balance.
 * - steps: "[points] points = [amount] off" or "[points] points = [percent]% off, at most [max]". The customer picks a
 *   step they have reached and spends its points.
 *
 * Optional limits: the fewest points a customer may use, and the largest share (%) of the items points may pay.
 * Everything is in whole fils and worked out here from the server's own values. An order keeps the snapshot it was
 * placed under (orders.points_redeem), so a later change by the admin affects new orders only.
 */
final class Redeem
{
    /**
     * @param  list<array{points: int, kind: string, amount_fils: int|null, percent: int|null, max_fils: int|null}>  $steps
     */
    public function __construct(
        public readonly string $mode,
        public readonly int $valuePoints,
        public readonly int $valueFils,
        public readonly array $steps,
        public readonly ?int $minPoints,
        public readonly ?int $maxShare,
    ) {}

    public static function enabled(): bool
    {
        return Rule::enabled() && (bool) config('shop.loyalty.redeem.enabled');
    }

    public static function rewardsEnabled(): bool
    {
        return Rule::enabled() && config('shop.loyalty.rewards_enabled', true) !== false;
    }

    public static function current(): self
    {
        $config = (array) config('shop.loyalty.redeem');

        return new self(
            ($config['mode'] ?? 'value') === 'steps' ? 'steps' : 'value',
            max(1, (int) ($config['value']['points'] ?? 1)),
            max(0, Fils::of($config['value']['jod'] ?? 0)),
            self::cleanSteps($config['steps'] ?? []),
            filled($config['min_points'] ?? null) ? max(1, (int) $config['min_points']) : null,
            filled($config['max_share'] ?? null) ? max(1, min(100, (int) $config['max_share'])) : null,
        );
    }

    /**
     * Steps as saved (JOD) to steps in fils, sorted by points; a step that cannot give anything is left out.
     *
     * @param  iterable<mixed>  $steps
     * @return list<array{points: int, kind: string, amount_fils: int|null, percent: int|null, max_fils: int|null}>
     */
    public static function cleanSteps(iterable $steps): array
    {
        return collect($steps)
            ->map(fn ($step): array => [
                'points' => max(0, (int) data_get($step, 'points')),
                'kind' => data_get($step, 'kind') === 'percent' ? 'percent' : 'amount',
                'amount_fils' => data_get($step, 'kind') === 'percent' ? null : Fils::of(data_get($step, 'amount')),
                'percent' => data_get($step, 'kind') === 'percent' ? max(0, min(100, (int) data_get($step, 'percent'))) : null,
                'max_fils' => data_get($step, 'kind') === 'percent' && filled(data_get($step, 'max')) ? Fils::of(data_get($step, 'max')) : null,
            ])
            ->filter(fn (array $step): bool => $step['points'] > 0 && ($step['kind'] === 'percent' ? $step['percent'] > 0 : $step['amount_fils'] > 0))
            ->sortBy('points')
            ->values()
            ->all();
    }

    /** @return array<string, mixed> what the order keeps */
    public function snapshot(?array $step = null): array
    {
        return array_filter([
            'mode' => $this->mode,
            'value_points' => $this->mode === 'value' ? $this->valuePoints : null,
            'value_fils' => $this->mode === 'value' ? $this->valueFils : null,
            'step' => $step,
            'min_points' => $this->minPoints,
            'max_share' => $this->maxShare,
        ], fn ($value): bool => $value !== null);
    }

    /** The most the points may take off these items: the items themselves, or the share limit of them. */
    public function capFils(int $itemsFils): int
    {
        $cap = max(0, $itemsFils);

        return $this->maxShare ? intdiv($cap * $this->maxShare, 100) : $cap;
    }

    /**
     * The discount for a customer's choice, checked against their balance.
     * $choice is ['points' => n] for the value way (n = 0 or null: all the points) or ['step' => points] for steps.
     *
     * @param  array{points?: int|null, step?: int|null}  $choice
     * @return array{points: int, discount_fils: int, step: array<string, mixed>|null}
     */
    public function apply(int $balance, int $itemsFils, array $choice): array
    {
        if ($this->minPoints && $balance < $this->minPoints) {
            throw ValidationException::withMessages(['points' => __('loyalty.redeem.min', ['n' => $this->minPoints])]);
        }

        $cap = $this->capFils($itemsFils);

        if ($this->mode === 'steps') {
            $step = collect($this->steps)->firstWhere('points', (int) ($choice['step'] ?? 0));
            if (! $step) {
                throw ValidationException::withMessages(['points' => __('loyalty.redeem.pick_step')]);
            }
            if ($balance < $step['points']) {
                throw ValidationException::withMessages(['points' => __('loyalty.why.points', ['n' => $step['points'] - $balance])]);
            }
            if ($this->minPoints && $step['points'] < $this->minPoints) {
                throw ValidationException::withMessages(['points' => __('loyalty.redeem.min', ['n' => $this->minPoints])]);
            }
            $discount = min($this->stepFils($step, $itemsFils), $cap);
            if ($discount <= 0) {
                throw ValidationException::withMessages(['points' => __('loyalty.redeem.too_small')]);
            }

            return ['points' => $step['points'], 'discount_fils' => $discount, 'step' => $step];
        }

        $wanted = (int) ($choice['points'] ?? 0);
        $wanted = $wanted <= 0 ? $balance : $wanted;
        if ($wanted > $balance) {
            throw ValidationException::withMessages(['points' => __('loyalty.why.points', ['n' => $wanted - $balance])]);
        }
        if ($this->minPoints && $wanted < $this->minPoints) {
            throw ValidationException::withMessages(['points' => __('loyalty.redeem.min', ['n' => $this->minPoints])]);
        }
        if ($this->valueFils <= 0) {
            throw ValidationException::withMessages(['points' => __('loyalty.redeem.too_small')]);
        }

        // Whole groups only, and no more than the items (and the share limit) can take
        $groups = min(intdiv($wanted, $this->valuePoints), intdiv($cap, $this->valueFils));
        if ($groups <= 0) {
            throw ValidationException::withMessages(['points' => __('loyalty.redeem.too_small')]);
        }
        $points = $groups * $this->valuePoints;
        if ($this->minPoints && $points < $this->minPoints) {
            throw ValidationException::withMessages(['points' => __('loyalty.redeem.min', ['n' => $this->minPoints])]);
        }

        return ['points' => $points, 'discount_fils' => $groups * $this->valueFils, 'step' => null];
    }

    /**
     * What a balance gives now on an order of unknown size (the "نقاتي" page): the value way's discount, or the largest
     * step reached; null when nothing is reached yet.
     *
     * @return array{points: int, discount_fils: int|null, step: array<string, mixed>|null}|null
     */
    public function worth(int $balance): ?array
    {
        if ($this->minPoints && $balance < $this->minPoints) {
            return null;
        }
        if ($this->mode === 'value') {
            $groups = intdiv($balance, $this->valuePoints);

            return $groups > 0 && $this->valueFils > 0 ? ['points' => $groups * $this->valuePoints, 'discount_fils' => $groups * $this->valueFils, 'step' => null] : null;
        }

        $step = collect($this->steps)->filter(fn (array $step): bool => $step['points'] <= $balance && (! $this->minPoints || $step['points'] >= $this->minPoints))->last();

        return $step ? ['points' => $step['points'], 'discount_fils' => $step['kind'] === 'amount' ? $step['amount_fils'] : null, 'step' => $step] : null;
    }

    /** Points still needed for the first value group, the minimum, or the next step; null when nothing is ahead. */
    public function leftToNext(int $balance): ?int
    {
        $targets = [];
        if ($this->minPoints && $balance < $this->minPoints) {
            $targets[] = $this->minPoints;
        }
        if ($this->mode === 'value' && $balance < $this->valuePoints) {
            $targets[] = $this->valuePoints;
        }
        if ($this->mode === 'steps') {
            $next = collect($this->steps)->first(fn (array $step): bool => $step['points'] > $balance);
            if ($next) {
                $targets[] = $next['points'];
            }
        }

        return $targets ? max($targets) - $balance : null;
    }

    /** @param  array{kind: string, amount_fils: int|null, percent: int|null, max_fils: int|null}  $step */
    public function stepFils(array $step, int $itemsFils): int
    {
        if ($step['kind'] === 'amount') {
            return (int) $step['amount_fils'];
        }

        $fils = intdiv(max(0, $itemsFils) * (int) $step['percent'], 100);

        return $step['max_fils'] !== null ? min($fils, (int) $step['max_fils']) : $fils;
    }

    /**
     * What it costs the shop under the present earning rule: per 100 JOD of purchases, the JOD that come back. For a
     * percentage step it is the largest discount (its max), or null without one.
     */
    public static function returnPer100(Rule $earn, int $points, ?int $fils): ?float
    {
        if ($fils === null || $points <= 0 || $earn->points <= 0) {
            return null;
        }

        // 100 JOD earn (100000 / amount_fils) × earn points; each point is worth fils / points
        return round((100000 / $earn->amountFils) * $earn->points * ($fils / $points) / 1000, 2);
    }

    /** The step's line: "20 نقطة = خصم 2.00 د.أ" or "40 نقطة = خصم 20% (حتى 5.00 د.أ)". */
    public static function stepLabel(array $step, ?string $locale = null): string
    {
        $what = $step['kind'] === 'percent'
            ? __('loyalty.redeem.percent_off', ['p' => $step['percent']], $locale).($step['max_fils'] !== null ? ' '.__('loyalty.redeem.up_to', ['v' => Money::format(Fils::toJod($step['max_fils']), $locale)], $locale) : '')
            : __('loyalty.redeem.amount_off', ['v' => Money::format(Fils::toJod((int) $step['amount_fils']), $locale)], $locale);

        return __('loyalty.redeem.step_line', ['n' => $step['points'], 'what' => $what], $locale);
    }
}
