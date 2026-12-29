<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Shop\OrderTimes;
use Database\Factories\OrderStatusChangeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderStatusChange extends Model
{
    /** @use HasFactory<OrderStatusChangeFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = ['order_id', 'from_status', 'to_status', 'user_id', 'reason', 'minutes', 'promised_at'];

    protected function casts(): array
    {
        return [
            'from_status' => OrderStatus::class,
            'to_status' => OrderStatus::class,
            'created_at' => 'datetime',
            'minutes' => 'integer',
            'promised_at' => 'datetime',
        ];
    }

    /** A time change (−5 / +5 after accepting): the status stays as it was. */
    public function isTimeChange(): bool
    {
        return $this->from_status !== null && $this->from_status === $this->to_status;
    }

    /**
     * The history line's words: the status, or for a time change "الوقت +5 د · جاهز 9:45 م".
     */
    public function label(?string $locale = null): string
    {
        if (! $this->isTimeChange()) {
            $label = $this->to_status->label($locale);

            return $this->minutes !== null ? $label.' · '.__('orders.times.minutes_n', ['n' => $this->minutes], $locale) : $label;
        }

        return __('orders.times.change_line', [
            'n' => ($this->minutes > 0 ? '+' : '').$this->minutes,
            'at' => $this->promised_at ? OrderTimes::clock($this->promised_at, $locale) : '—',
        ], $locale);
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
