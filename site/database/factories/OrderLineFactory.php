<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderLine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderLine>
 */
class OrderLineFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'name_ar' => 'لاتيه',
            'name_en' => 'Latte',
            'unit_price' => 3.00,
            'qty' => 1,
            'options' => [],
            'note' => null,
            'total' => 3.00,
        ];
    }
}
