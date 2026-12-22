<?php

namespace Database\Factories;

use App\Models\ContactMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContactMessage>
 */
class ContactMessageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'phone' => '07'.fake()->numerify('########'),
            'email' => fake()->safeEmail(),
            'message' => fake()->sentence(),
            'locale' => 'ar',
        ];
    }
}
