<?php

namespace App\Models;

use App\Enums\LoyaltyEntryType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * One row of a customer's points record. Rows are only ever added: a saved row cannot be changed or deleted, and the
 * balance is always the sum of the rows (App\Shop\Loyalty\Points). `key` is unique, so the same event cannot be
 * recorded twice (for example "earn:order:12").
 */
class LoyaltyEntry extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['customer_id', 'order_id', 'type', 'points', 'key', 'reason', 'user_id'];

    protected function casts(): array
    {
        return [
            'type' => LoyaltyEntryType::class,
            'points' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('A points record row is never edited.'));
        static::deleting(fn () => throw new LogicException('A points record row is never deleted.'));
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
