<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        $subtotal = fake()->numberBetween(200, 20000);
        $shipping = $subtotal >= 1000 ? 0 : 50;

        return [
            'user_id' => User::factory(),
            'customer_name' => fake()->name(),
            'phone' => '069'.fake()->numerify('######'),
            'address' => fake()->streetAddress(),
            'city' => 'Chișinău',
            'payment_method' => fake()->randomElement(['cash', 'card']),
            'comment' => null,
            'subtotal' => $subtotal,
            'shipping' => $shipping,
            'total' => $subtotal + $shipping,
            'status' => OrderStatus::New,
        ];
    }
}
