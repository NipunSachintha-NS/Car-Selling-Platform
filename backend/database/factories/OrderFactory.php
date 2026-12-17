<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::newOrderId(),
            'user_id' => User::factory(),
            'vehicle_id' => Vehicle::factory(),
            'vehicle_title' => '2020 Toyota Corolla',
            'customer_name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => '0771234567',
            'address' => '1 Galle Road',
            'city' => 'Colombo',
            'amount' => 9500000,
            'currency' => 'LKR',
            'status' => Order::STATUS_PENDING,
        ];
    }
}
