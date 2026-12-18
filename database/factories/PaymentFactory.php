<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'branch_id' => fn (array $attributes): int => (int) Order::query()
                ->findOrFail($attributes['order_id'])
                ->branch_id,
            'payment_method_id' => PaymentMethod::factory(),
            'cash_session_id' => null,
            'payment_number' => fake()->unique()->bothify('PAY-???-########-######'),
            'amount' => fake()->numberBetween(1_000, 1_000_000),
            'paid_at' => now(),
            'reference_number' => null,
            'status' => Payment::STATUS_SUCCESS,
            'idempotency_key' => (string) Str::uuid(),
            'notes' => null,
            'received_by' => User::factory(),
        ];
    }
}
