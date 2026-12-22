<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'slug' => str($name)->slug(),
            'name_ar' => 'فئة '.$name,
            'name_en' => ucfirst($name),
            'sort' => fake()->numberBetween(1, 50),
            'visible' => true,
        ];
    }

    public function hidden(): static
    {
        return $this->state(['visible' => false, 'sort' => null]);
    }
}
