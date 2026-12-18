<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\PaymentSequence;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentSequence>
 */
class PaymentSequenceFactory extends Factory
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
            'period' => now()->format('Ymd'),
            'last_number' => fake()->numberBetween(0, 5000),
        ];
    }
}
