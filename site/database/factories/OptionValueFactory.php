<?php

namespace Database\Factories;

use App\Models\OptionGroup;
use App\Models\OptionValue;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OptionValue>
 */
class OptionValueFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->word();

        return [
            'option_group_id' => OptionGroup::factory(),
            'name_ar' => 'خيار '.$name,
            'name_en' => ucfirst($name),
            'price' => 0,
        ];
    }
}
