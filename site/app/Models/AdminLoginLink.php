<?php

namespace App\Models;

use Database\Factories\AdminLoginLinkFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * A single-use, 60-second link that opens the web admin inside the dashboard app for the owner who asked for it.
 * The secret is shown once, in the API answer; only its SHA-256 hash is stored.
 */
class AdminLoginLink extends Model
{
    /** @use HasFactory<AdminLoginLinkFactory> */
    use HasFactory;

    public const LIFETIME_SECONDS = 60;

    protected $fillable = ['user_id', 'token_hash', 'expires_at', 'used_at'];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Makes a new link for [$user] and returns the secret, which is not stored.
     */
    public static function issue(User $user): string
    {
        $secret = Str::random(64);

        self::create([
            'user_id' => $user->id,
            'token_hash' => self::hash($secret),
            'expires_at' => now()->addSeconds(self::LIFETIME_SECONDS),
        ]);

        // Old links are of no use to anyone: keep the table small.
        self::where('expires_at', '<', now()->subDay())->delete();

        return $secret;
    }

    /**
     * Uses the link with [$secret] once: the owner it belongs to, or null when it is unknown, used or expired.
     * Marking it used is one conditional update, so two requests with the same link cannot both get in.
     */
    public static function redeem(string $secret): ?User
    {
        $link = self::with('user')->where('token_hash', self::hash($secret))->first();

        if (! $link || $link->used_at || $link->expires_at->isPast()) {
            return null;
        }

        $claimed = self::whereKey($link->id)->whereNull('used_at')->update(['used_at' => now()]);

        return $claimed === 1 && $link->user?->isOwner() ? $link->user : null;
    }

    public static function hash(string $secret): string
    {
        return hash('sha256', $secret);
    }
}
