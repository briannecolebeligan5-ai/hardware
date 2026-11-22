<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserAddress>
 */
class UserAddressFactory extends Factory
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
            'label' => 'Home',
            'recipient_name' => fake()->name(),
            'phone' => fake()->numerify('09#########'),
            'address_line' => fake()->streetAddress(),
            'city' => fake()->city(),
            'province' => fake()->randomElement(['Metro Manila', 'Cebu', 'Davao del Sur']),
            'postal_code' => fake()->numerify('####'),
            'is_default' => false,
        ];
    }
}
