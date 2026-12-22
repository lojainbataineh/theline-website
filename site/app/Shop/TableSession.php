<?php

namespace App\Shop;

use App\Models\SalesUnit;
use Illuminate\Support\Carbon;

/**
 * The table (or street) session a QR scan starts: 30 minutes, as on Baianati Platform. Orders placed during it go
 * to the unit's table or car instead of pickup. A table reached by QR also carries the number of people for the
 * per-person fee (0.50 JOD a person, source/admin-audit.md), asked once per scan.
 */
final class TableSession
{
    private const SESSION_KEY = 'sales_unit';

    public function __construct(
        public readonly SalesUnit $unit,
        public readonly string $scannedCode,
        public readonly bool $fromQr,
        public readonly Carbon $expiresAt,
        public readonly int $people = 0,
    ) {}

    /**
     * Starts a session from a ?table= value. Unknown or inactive units start nothing.
     */
    public static function start(?string $table, ?string $source = null): ?self
    {
        $table = trim((string) $table);
        $unit = mb_strlen($table) <= 60 ? SalesUnit::findByCode($table) : null;

        if (! $unit) {
            return null;
        }

        $session = new self($unit, $table, $source === 'qr', now()->addMinutes((int) config('shop.sales_units.session_minutes')));
        $session->remember();

        return $session;
    }

    public static function current(): ?self
    {
        $stored = session(self::SESSION_KEY);

        if (! is_array($stored) || ! isset($stored['unit_id'])) {
            return null;
        }

        $expiresAt = Carbon::parse($stored['expires_at']);
        $unit = $expiresAt->isFuture() ? SalesUnit::where('active', true)->find($stored['unit_id']) : null;

        if (! $unit) {
            self::forget();

            return null;
        }

        return new self($unit, (string) $stored['code'], (bool) $stored['from_qr'], $expiresAt, (int) ($stored['people'] ?? 0));
    }

    public static function forget(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    public function remember(): void
    {
        session([self::SESSION_KEY => [
            'unit_id' => $this->unit->id,
            'code' => $this->scannedCode,
            'from_qr' => $this->fromQr,
            'expires_at' => $this->expiresAt->toIso8601String(),
            'people' => $this->people,
        ]]);
    }

    /**
     * The same session with a new people count (1–99).
     */
    public function withPeople(int $people): self
    {
        $session = new self($this->unit, $this->scannedCode, $this->fromQr, $this->expiresAt,
            max(1, min((int) config('shop.sales_units.max_people'), $people)));
        $session->remember();

        return $session;
    }

    public function isTable(): bool
    {
        return $this->unit->isTable();
    }

    public function isStreet(): bool
    {
        return $this->unit->isStreet();
    }

    /**
     * The checkout channel this unit orders through.
     */
    public function channel(): string
    {
        return $this->isStreet() ? 'street' : 'table';
    }

    public function label(): string
    {
        return $this->unit->label();
    }

    public function showsWaiterButton(): bool
    {
        return $this->isTable() && config('shop.sales_units.call_waiter');
    }

    /**
     * The per-person fee applies to table orders that came from a QR scan (platform getQrPersonCountCharge).
     */
    public function chargesPerPerson(): bool
    {
        return $this->isTable() && $this->fromQr && (float) config('shop.sales_units.per_person_fee') > 0;
    }

    /**
     * People counted for the fee; 1 until the guest answers (dismissing the question keeps 1, as in the prototype).
     */
    public function peopleCount(): int
    {
        return $this->chargesPerPerson() ? max(1, $this->people) : 0;
    }

    public function personFee(): float
    {
        return Money::round($this->peopleCount() * (float) config('shop.sales_units.per_person_fee'));
    }

    public function secondsLeft(): int
    {
        return max(0, (int) now()->diffInSeconds($this->expiresAt, false));
    }
}
