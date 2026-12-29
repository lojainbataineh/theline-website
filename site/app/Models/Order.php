<?php

namespace App\Models;

use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Shop\Loyalty\Points;
use App\Shop\Loyalty\Rule;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    protected $fillable = [
        'number', 'reference', 'customer_id', 'customer_name', 'customer_phone', 'channel', 'delivery_method',
        'sales_unit_id', 'sales_unit_name', 'table_code', 'address', 'distance_km', 'car_type', 'car_color', 'people',
        'subtotal', 'delivery_fee', 'person_fee', 'discount', 'total', 'payment_method', 'payment_status', 'receipt_path',
        'payment_reference', 'payment_note', 'payment_reviewed_at', 'payment_reviewed_by', 'notes', 'prep_minutes', 'status', 'locale',
        'loyalty_points', 'loyalty_rule', 'reward_id', 'reward', 'reward_points', 'reward_value',
        'terms_accepted_at', 'terms_version',
    ];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'channel' => OrderChannel::class,
            'status' => OrderStatus::class,
            'payment_method' => PaymentMethod::class,
            'payment_status' => PaymentStatus::class,
            'payment_reviewed_at' => 'datetime',
            'address' => 'array',
            'distance_km' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'person_fee' => 'decimal:2',
            'people' => 'integer',
            'discount' => 'decimal:2',
            'total' => 'decimal:2',
            'prep_minutes' => 'integer',
            'loyalty_points' => 'integer',
            'loyalty_rule' => 'array',
            'reward' => 'array',
            'reward_points' => 'integer',
            'reward_value' => 'decimal:2',
            'terms_accepted_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    /**
     * Orders still on the live board.
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereNotIn('status', [OrderStatus::Completed, OrderStatus::Cancelled]);
    }

    /**
     * Moves the order on and records the change. Only the next step (or Cancelled, with a reason) is allowed. The row
     * is locked and read again first, so when two devices tap at the same moment only one move happens.
     */
    public function moveTo(OrderStatus $to, ?User $by = null, ?string $reason = null): void
    {
        if ($to === OrderStatus::Cancelled && blank($reason)) {
            throw new InvalidArgumentException('A cancelled order needs a reason.');
        }

        DB::transaction(function () use ($to, $by, $reason): void {
            $from = self::whereKey($this->getKey())->lockForUpdate()->value('status');
            $from = $from instanceof OrderStatus ? $from : OrderStatus::from($from);
            $this->status = $from;
            $this->syncOriginalAttribute('status');

            if (! $from->canMoveTo($to, $this->channel)) {
                throw new InvalidArgumentException("Order {$this->number} cannot move from {$from->value} to {$to->value}.");
            }

            $this->update(['status' => $to]);
            $this->statusChanges()->create([
                'from_status' => $from->value,
                'to_status' => $to->value,
                'user_id' => $by?->id,
                'reason' => $reason,
            ]);

            // Points earned, spent, released or taken back in the same transaction (FEATURE-REVIEW item 13)
            Points::orderMoved($this, $from, $to);
        });
    }

    /**
     * The customer withdraws the order, only while the shop has not accepted it (FEATURE-REVIEW item 7). The row is
     * locked first, so an accept and a cancel at the same moment cannot both win: the one that comes second finds the
     * order no longer pending. Recorded with no team member (the history reads "the customer").
     * Returns false when the shop accepted (or closed) it first.
     */
    public function cancelByCustomer(?string $reason = null): bool
    {
        return DB::transaction(function () use ($reason): bool {
            $status = self::whereKey($this->getKey())->lockForUpdate()->value('status');
            $status = $status instanceof OrderStatus ? $status : OrderStatus::from($status);

            if ($status !== OrderStatus::Pending) {
                $this->status = $status;

                return false;
            }

            $this->moveTo(OrderStatus::Cancelled, null, filled($reason) ? trim($reason) : __('orders.cancel_self.default_reason', [], $this->locale ?? 'ar'));

            return true;
        });
    }

    /**
     * The team checked the CliQ receipt and the transfer arrived: record the bank's transfer reference.
     */
    public function confirmPayment(User $by, string $reference): void
    {
        $this->reviewPayment(PaymentStatus::Paid, $by, reference: trim($reference));
    }

    /**
     * The CliQ transfer did not arrive or does not match: the reason is shown to the customer.
     */
    public function rejectPayment(User $by, string $reason): void
    {
        $this->reviewPayment(PaymentStatus::Rejected, $by, note: trim($reason));
    }

    public function awaitsPaymentReview(): bool
    {
        return $this->payment_method === PaymentMethod::Cliq && $this->payment_status === PaymentStatus::AwaitingReview;
    }

    private function reviewPayment(PaymentStatus $to, User $by, ?string $reference = null, ?string $note = null): void
    {
        if (! $this->awaitsPaymentReview()) {
            throw new InvalidArgumentException("Order {$this->number} has no CliQ payment waiting for review.");
        }
        if ($to === PaymentStatus::Paid && blank($reference)) {
            throw new InvalidArgumentException('A confirmed CliQ payment needs the transfer reference.');
        }
        if ($to === PaymentStatus::Rejected && blank($note)) {
            throw new InvalidArgumentException('A rejected CliQ payment needs a reason.');
        }

        $this->update([
            'payment_status' => $to,
            'payment_reference' => $reference,
            'payment_note' => $note,
            'payment_reviewed_at' => now(),
            'payment_reviewed_by' => $by->id,
        ]);
    }

    /**
     * Where the order goes, as the team reads it: the table and sales unit, the car, or the address.
     */
    public function placeLabel(?string $locale = null): string
    {
        return match ($this->channel) {
            OrderChannel::Delivery => collect([$this->address['building'] ?? null, $this->address['street'] ?? null])->filter()->implode('، '),
            OrderChannel::Pickup => $this->channel->label($locale),
            OrderChannel::Table, OrderChannel::Street => ($this->salesUnit?->label($locale) ?? $this->sales_unit_name)
                .($this->channel === OrderChannel::Street ? ' — '.$this->car_type.' / '.$this->car_color : ''),
        };
    }

    /**
     * Google Maps link for the driver: the customer's pin when the address has one, otherwise a search for the
     * address text in the shop's city. Shown on the live screen, in the admin and in the app (protocol Step 8).
     */
    public function mapUrl(): ?string
    {
        if ($this->channel !== OrderChannel::Delivery) {
            return null;
        }

        $address = $this->address ?? [];

        if (isset($address['lat'], $address['lng'])) {
            return 'https://www.google.com/maps/search/?api=1&query='.$address['lat'].','.$address['lng'];
        }

        $text = collect([$address['building'] ?? null, $address['street'] ?? null, config('shop.contact.city.en')])->filter()->implode(', ');

        return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($text);
    }

    /** True when Google did not answer and the distance is the straight line × 1.3 (protocol Step 8). */
    public function distanceEstimated(): bool
    {
        return (bool) ($this->address['estimated'] ?? false);
    }

    public function cancelReason(): ?string
    {
        return $this->statusChanges->firstWhere('to_status', OrderStatus::Cancelled->value)?->reason;
    }

    public function paymentReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payment_reviewed_by');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function salesUnit(): BelongsTo
    {
        return $this->belongsTo(SalesUnit::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(OrderLine::class);
    }

    public function rating(): HasOne
    {
        return $this->hasOne(OrderRating::class);
    }

    /** A completed order of this customer that has no rating yet can be rated (FEATURE-REVIEW item 4). */
    public function canBeRatedBy(?Customer $customer): bool
    {
        return $customer !== null
            && $customer->id === $this->customer_id
            && $this->status === OrderStatus::Completed
            && ! $this->rating()->exists();
    }

    /** The order was placed while loyalty points were on (loyalty_points is null for older orders and when off). */
    public function hasLoyalty(): bool
    {
        return $this->loyalty_points !== null;
    }

    public function loyaltyRule(): ?Rule
    {
        return Rule::fromSnapshot($this->loyalty_rule);
    }

    /** The reward's name as it was when the order was placed. */
    public function rewardName(?string $locale = null): ?string
    {
        if (! $this->reward) {
            return null;
        }
        $locale ??= app()->getLocale();

        return ($locale === 'en' ? ($this->reward['name_en'] ?? null) : null) ?: ($this->reward['name_ar'] ?? null);
    }

    /**
     * The invoice's points block (order page and printed receipt), or null when the system is off now or was off
     * when the order was placed: then both stay exactly as they were (FEATURE-REVIEW item 13).
     *
     * @return array{points: int, pending: bool, cancelled: bool, reward: string|null, reward_points: int, returned: bool, balance: int|null, next: array{left: int, name: string}|null}|null
     */
    public function loyaltyInvoice(?string $locale = null): ?array
    {
        if (! Rule::enabled() || (! $this->hasLoyalty() && $this->reward === null)) {
            return null;
        }

        $balance = $this->customer_id ? Points::balance($this->customer_id) : null;
        $next = $balance !== null ? Points::nextReward($balance) : null;

        return [
            'points' => (int) $this->loyalty_points,
            'pending' => $this->status->isOpen(),
            'cancelled' => $this->status === OrderStatus::Cancelled,
            'reward' => $this->rewardName($locale),
            'reward_points' => (int) $this->reward_points,
            'returned' => $this->status === OrderStatus::Cancelled && (int) $this->reward_points > 0,
            'balance' => $balance,
            'next' => $next ? ['left' => $next['left'], 'name' => $next['reward']->name($locale)] : null,
        ];
    }

    /** Offer savings on the paid lines: (price before the offer − price paid) × qty. Reward lines are not offers. */
    public function offerDiscount(): float
    {
        return round((float) $this->lines->where('reward', false)->whereNotNull('list_price')
            ->sum(fn (OrderLine $line): float => ((float) $line->list_price - (float) $line->unit_price) * $line->qty), 2);
    }

    public function statusChanges(): HasMany
    {
        return $this->hasMany(OrderStatusChange::class)->orderBy('id');
    }
}
