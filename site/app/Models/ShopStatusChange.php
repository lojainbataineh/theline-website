<?php

namespace App\Models;

use App\Enums\ShopState;
use Database\Factories\ShopStatusChangeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One change of the shop status: what it became, for how long, who changed it, from where (app, ops, admin, api)
 * and when.
 */
class ShopStatusChange extends Model
{
    /** @use HasFactory<ShopStatusChangeFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = ['status', 'extra_minutes', 'ends_at', 'user_id', 'source', 'created_at'];

    protected function casts(): array
    {
        return [
            'status' => ShopState::class,
            'extra_minutes' => 'integer',
            'ends_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
