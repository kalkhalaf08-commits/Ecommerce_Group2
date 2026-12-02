<?php

namespace App\Modules\Orders\Database\factories;

use App\Modules\Orders\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'reservation_id' => Str::uuid(),
            'status' => fake()->randomElement(\App\Modules\Orders\Enums\OrderStatus::cases()),
            'total_amount' => fake()->randomFloat(2, 10, 1000),
        ];
    }
}
