<?php

namespace App\Models;

use Database\Factories\WaiterCallFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaiterCall extends Model
{
    /** @use HasFactory<WaiterCallFactory> */
    use HasFactory;

    /** Seconds between two calls from the same table session, as on the platform. */
    public const COOLDOWN_SECONDS = 300;

    protected $fillable = ['sales_unit_id', 'session_id', 'note', 'handled_at', 'handled_by'];

    protected function casts(): array
    {
        return ['handled_at' => 'datetime'];
    }

    #[Scope]
    protected function waiting(Builder $query): void
    {
        $query->whereNull('handled_at');
    }

    public function salesUnit(): BelongsTo
    {
        return $this->belongsTo(SalesUnit::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
