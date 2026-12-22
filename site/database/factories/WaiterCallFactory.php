<?php

namespace Database\Factories;

use App\Models\SalesUnit;
use App\Models\WaiterCall;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<WaiterCall>
 */
class WaiterCallFactory extends Factory
{
    public function definition(): array
    {
        return [
            'sales_unit_id' => SalesUnit::factory(),
            'session_id' => Str::random(40),
            'note' => null,
        ];
    }
}
