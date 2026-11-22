<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'order_number' => fake()->unique()->bothify('ELI-######-?????'),
            'status' => 'pending',
            'total' => fake()->randomFloat(2, 100, 10000),
            'shipping_address' => fake()->address(),
            'phone' => fake()->phoneNumber(),
        ];
    }
}
