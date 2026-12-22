<?php

namespace Database\Factories;

use App\Models\OptionGroup;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OptionGroup>
 */
class OptionGroupFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'name_ar' => 'اختر',
            'name_en' => 'Choose',
            'type' => OptionGroup::TYPE_SINGLE,
            'required' => false,
        ];
    }

    public function required(): static
    {
        return $this->state(['required' => true]);
    }

    public function multiple(): static
    {
        return $this->state(['type' => OptionGroup::TYPE_MULTIPLE]);
    }
}
