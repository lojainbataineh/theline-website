<?php

namespace App\Shop;

use App\Enums\ShopState;
use App\Models\ShopStatusChange;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The shop's one ordering status (open, busy or paused), shared by the storefront, /ops, the web admin and the app.
 *
 * It is saved as one shop setting. A busy status keeps its end time, and the status is worked out from that time
 * whenever it is read, so busy turns back to open by itself without a scheduled job. Every change is recorded with
 * who made it, where and when (shop_status_changes).
 */
final readonly class ShopStatus
{
    public const SETTING = 'shop_status';

    /** Extra minutes the team can pick while busy. */
    public const EXTRA_MINUTES = [10, 20, 30, 45];

    /** How long busy lasts, in minutes; null means until someone turns it off. */
    public const DURATIONS = [30, 60, 120];

    public function __construct(
        public ShopState $state,
        public int $extraMinutes = 0,
        public ?CarbonImmutable $endsAt = null,
        public ?string $changedBy = null,
        public ?CarbonImmutable $changedAt = null,
    ) {}

    /**
     * The status in force now. A busy status whose end time has passed counts as open.
     */
    public static function current(): self
    {
        $saved = ShopSettings::get(self::SETTING);

        if (! is_array($saved) || ! ($state = ShopState::tryFrom((string) ($saved['status'] ?? '')))) {
            return new self(ShopState::Open);
        }

        $endsAt = filled($saved['ends_at'] ?? null) ? CarbonImmutable::parse($saved['ends_at']) : null;
        $changedAt = filled($saved['changed_at'] ?? null) ? CarbonImmutable::parse($saved['changed_at']) : null;
        $changedBy = $saved['changed_by_name'] ?? null;

        if ($state === ShopState::Busy && $endsAt && $endsAt->lessThanOrEqualTo(now())) {
            return new self(ShopState::Open, changedBy: $changedBy, changedAt: $endsAt);
        }

        return new self(
            $state,
            $state === ShopState::Busy ? (int) ($saved['extra_minutes'] ?? 0) : 0,
            $state === ShopState::Busy ? $endsAt : null,
            $changedBy,
            $changedAt,
        );
    }

    /**
     * Change the status and record who changed it. Busy needs one of the extra-minute choices, and lasts
     * [$durationMinutes] (one of DURATIONS) or, when null, until it is turned off.
     *
     * @param  string  $source  where the change was made: app, ops, admin or api
     */
    public static function change(ShopState $state, ?User $user, string $source, ?int $extraMinutes = null, ?int $durationMinutes = null): self
    {
        if ($state === ShopState::Busy) {
            if (! in_array($extraMinutes, self::EXTRA_MINUTES, true)) {
                throw new InvalidArgumentException('Busy needs one of the extra-minute choices.');
            }
            if ($durationMinutes !== null && ! in_array($durationMinutes, self::DURATIONS, true)) {
                throw new InvalidArgumentException('Busy lasts 30, 60 or 120 minutes, or until it is turned off.');
            }
        } else {
            $extraMinutes = null;
            $durationMinutes = null;
        }

        $now = CarbonImmutable::now();
        $endsAt = $durationMinutes ? $now->addMinutes($durationMinutes) : null;

        DB::transaction(function () use ($state, $user, $source, $extraMinutes, $endsAt, $now): void {
            ShopSettings::set(self::SETTING, [
                'status' => $state->value,
                'extra_minutes' => $extraMinutes,
                'ends_at' => $endsAt?->toIso8601String(),
                'changed_by' => $user?->id,
                'changed_by_name' => $user?->name,
                'changed_at' => $now->toIso8601String(),
            ]);

            ShopStatusChange::create([
                'status' => $state,
                'extra_minutes' => $extraMinutes,
                'ends_at' => $endsAt,
                'user_id' => $user?->id,
                'source' => $source,
                'created_at' => $now,
            ]);
        });

        return self::current();
    }

    /**
     * The status the old "receiving orders" switch stood for: on is open, off is paused.
     */
    public static function fromReceiving(bool $receiving): ShopState
    {
        return $receiving ? ShopState::Open : ShopState::Paused;
    }

    /** The team's switch: false only while paused. The working hours are separate (closedBy). */
    public function acceptsOrders(): bool
    {
        return $this->state->acceptsOrders();
    }

    /**
     * What closes ordering now: 'pause' (the team's pause wins while it is on), 'hours' (outside the working hours,
     * or past "stop orders N minutes before closing"), or null when the site takes orders.
     */
    public function closedBy(): ?string
    {
        return match (true) {
            ! $this->acceptsOrders() => 'pause',
            ! OpeningHours::takesOrders() => 'hours',
            default => null,
        };
    }

    /** The site takes orders now: not paused and inside the hours. */
    public function takesOrders(): bool
    {
        return $this->closedBy() === null;
    }

    /** The busy minutes, only while orders come in. */
    public function activeExtraMinutes(): int
    {
        return $this->takesOrders() ? $this->extraMinutes : 0;
    }

    /**
     * Minutes left before busy ends by itself; null when it does not end by itself.
     */
    public function minutesLeft(): ?int
    {
        return $this->endsAt ? max(1, (int) ceil(now()->diffInSeconds($this->endsAt, false) / 60)) : null;
    }

    /**
     * What the API and the storefront scripts read.
     *
     * `accepts_orders` stays the team's switch for older app builds; `takes_orders` and `closed_by` add the hours.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $closedBy = $this->closedBy();

        return [
            'status' => $this->state->value,
            'accepts_orders' => $this->acceptsOrders(),
            'takes_orders' => $closedBy === null,
            'closed_by' => $closedBy,
            'hours_open' => OpeningHours::isOpen(),
            'opens_at' => $closedBy === 'hours' ? OpeningHours::opensAt()?->toIso8601String() : null,
            'opens_label' => $closedBy === 'hours' ? OpeningHours::opensLabel() : null,
            'closes_at' => OpeningHours::closesAt()?->toIso8601String(),
            'extra_minutes' => $this->extraMinutes,
            'ends_at' => $this->endsAt?->toIso8601String(),
            'changed_by' => $this->changedBy,
            'changed_at' => $this->changedAt?->toIso8601String(),
        ];
    }
}
