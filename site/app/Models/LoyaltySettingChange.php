<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One save of the loyalty settings that changed something: [{key, from, to}], by whom and from where (admin / app).
 */
class LoyaltySettingChange extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'source', 'changes'];

    protected function casts(): array
    {
        return ['changes' => 'array', 'created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Records the keys whose value changed; nothing when none did.
     *
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public static function record(?User $user, string $source, array $before, array $after): ?self
    {
        $changes = collect($after)
            ->filter(fn ($value, string $key): bool => json_encode($before[$key] ?? null) !== json_encode($value))
            ->map(fn ($value, string $key): array => ['key' => $key, 'from' => $before[$key] ?? null, 'to' => $value])
            ->values()
            ->all();

        return $changes ? self::create(['user_id' => $user?->id, 'source' => $source, 'changes' => $changes]) : null;
    }
}
