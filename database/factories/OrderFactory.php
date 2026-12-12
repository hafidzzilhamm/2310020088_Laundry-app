<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Customer;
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
            'branch_id' => Branch::factory(),
            'customer_id' => Customer::factory(),
            'order_number' => fake()->unique()->bothify('LDR-???-########-######'),
            'received_at' => now(),
            'estimated_completion_at' => now()->addHours(48),
            'completed_at' => null,
            'picked_up_at' => null,
            'status' => Order::STATUS_RECEIVED,
            'payment_status' => Order::PAYMENT_UNPAID,
            'subtotal' => 24000,
            'discount_amount' => 0,
            'additional_fee' => 0,
            'tax_amount' => 0,
            'total_amount' => 24000,
            'notes' => null,
            'created_by' => User::factory(),
            'updated_by' => null,
        ];
    }
}
