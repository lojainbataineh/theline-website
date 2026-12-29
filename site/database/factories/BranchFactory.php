<?php

namespace Database\Factories;

use App\Models\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Branch>
 */
class BranchFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name_ar' => 'فرع '.fake()->unique()->numberBetween(2, 999),
            'name_en' => 'Branch '.fake()->numberBetween(2, 999),
            'address_ar' => 'شارع الجامعة، إربد',
            'address_en' => 'University Street, Irbid',
            'hours_ar' => '10:00 – 22:00',
            'hours_en' => '10:00 – 22:00',
            'phone' => '0790000000',
            'map_url' => 'https://maps.app.goo.gl/example',
            'sort' => fake()->numberBetween(2, 50),
            'active' => true,
        ];
    }

    public function off(): static
    {
        return $this->state(['active' => false]);
    }
}
