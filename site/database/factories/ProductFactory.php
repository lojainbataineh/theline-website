<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'slug' => str($name)->slug(),
            'category_id' => Category::factory(),
            'name_ar' => 'صنف '.$name,
            'name_en' => ucfirst($name),
            'description_ar' => 'وصف '.$name,
            'description_en' => 'About '.$name,
            'price' => fake()->randomElement([1.5, 2.25, 3.0, 4.75]),
            'prep_time_min' => 15,
            'available' => true,
            'listed_on_menu' => true,
        ];
    }

    public function unavailable(): static
    {
        return $this->state(['available' => false]);
    }

    public function unlisted(): static
    {
        return $this->state(['listed_on_menu' => false]);
    }
}
