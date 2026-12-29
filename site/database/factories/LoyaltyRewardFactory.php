<?php

namespace Database\Factories;

use App\Enums\RewardType;
use App\Models\LoyaltyReward;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LoyaltyReward>
 */
class LoyaltyRewardFactory extends Factory
{
    public function definition(): array
    {
        return [
            'type' => RewardType::Discount,
            'points' => 10,
            'name_ar' => 'خصم دينار',
            'name_en' => '1 JOD off',
            'discount_fils' => 1000,
            'active' => true,
            'sort' => 0,
        ];
    }

    public function freeItem(?Product $product = null): static
    {
        return $this->state(fn (): array => [
            'type' => RewardType::FreeItem,
            'name_ar' => 'قهوة مجانية',
            'name_en' => 'Free coffee',
            'discount_fils' => null,
            'product_id' => $product?->id ?? Product::factory(),
        ]);
    }

    public function freeDelivery(): static
    {
        return $this->state(['type' => RewardType::FreeDelivery, 'name_ar' => 'توصيل مجاني', 'name_en' => 'Free delivery', 'discount_fils' => null]);
    }
}
