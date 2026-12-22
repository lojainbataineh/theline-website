<?php

namespace Database\Factories;

use App\Enums\SalesUnitKind;
use App\Models\SalesUnit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SalesUnit>
 */
class SalesUnitFactory extends Factory
{
    public function definition(): array
    {
        return [
            'kind' => SalesUnitKind::Table,
            'number' => fake()->unique()->numberBetween(100, 900),
            'active' => true,
        ];
    }

    public function street(): static
    {
        return $this->state(['kind' => SalesUnitKind::Street]);
    }

    public function inactive(): static
    {
        return $this->state(['active' => false]);
    }
}
