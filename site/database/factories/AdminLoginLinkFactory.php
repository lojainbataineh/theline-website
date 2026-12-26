<?php

namespace Database\Factories;

use App\Models\AdminLoginLink;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<AdminLoginLink>
 */
class AdminLoginLinkFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->owner(),
            'token_hash' => AdminLoginLink::hash(Str::random(64)),
            'expires_at' => now()->addSeconds(AdminLoginLink::LIFETIME_SECONDS),
            'used_at' => null,
        ];
    }
}
