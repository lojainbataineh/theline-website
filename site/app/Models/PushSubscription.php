<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One browser of a customer that gets order notifications (protocol Step 10, item 30).
 */
class PushSubscription extends Model
{
    protected $fillable = ['customer_id', 'endpoint', 'endpoint_hash', 'p256dh', 'auth', 'locale', 'last_sent_at'];

    protected function casts(): array
    {
        return ['last_sent_at' => 'datetime'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return array{endpoint: string, p256dh: string, auth: string} */
    public function forSending(): array
    {
        return ['endpoint' => $this->endpoint, 'p256dh' => $this->p256dh, 'auth' => $this->auth];
    }
}
