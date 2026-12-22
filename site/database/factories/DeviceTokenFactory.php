<?php

namespace Database\Factories;

use App\Models\DeviceToken;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeviceToken>
 */
class DeviceTokenFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $token = fake()->regexify('[A-Za-z0-9_:-]{152}');

        return [
            'user_id' => User::factory()->staff(),
            'token' => $token,
            'token_hash' => DeviceToken::hashOf($token),
            'platform' => 'android',
            'device_name' => 'Pixel',
            'last_seen_at' => now(),
        ];
    }
}
