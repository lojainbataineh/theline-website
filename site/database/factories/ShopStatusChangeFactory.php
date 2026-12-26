<?php

namespace Database\Factories;

use App\Enums\ShopState;
use App\Models\ShopStatusChange;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShopStatusChange>
 */
class ShopStatusChangeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'status' => ShopState::Open,
            'extra_minutes' => null,
            'ends_at' => null,
            'user_id' => null,
            'source' => 'admin',
            'created_at' => now(),
        ];
    }
}
