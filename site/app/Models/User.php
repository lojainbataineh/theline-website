<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Shop team accounts (owner or staff). Customers are not users: they sign in by phone (see Customer).
 */
#[Fillable(['name', 'email', 'password', 'role', 'locale', 'manage_loyalty'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'manage_loyalty' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // A removed account signs out of the app on every device
        static::deleting(fn (User $user) => $user->tokens()->delete());

        // Staff never hold the loyalty permission (FEATURE-REVIEW item 13)
        static::saving(function (User $user): void {
            if ($user->role !== UserRole::Owner) {
                $user->manage_loyalty = false;
            }
        });
    }

    public function isStaff(): bool
    {
        return $this->role !== null;
    }

    public function isOwner(): bool
    {
        return $this->role === UserRole::Owner;
    }

    /**
     * "إدارة نقاط الولاء": the earning rule, the rewards and manual point changes. Off by default; an owner turns it
     * on per owner account. Checked by the server on every API request (middleware "loyalty") and admin page.
     */
    public function canManageLoyalty(): bool
    {
        return $this->isOwner() && $this->manage_loyalty;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isStaff();
    }

    public function deviceTokens(): HasMany
    {
        return $this->hasMany(DeviceToken::class);
    }
}
