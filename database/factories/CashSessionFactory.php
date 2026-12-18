<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\CashSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CashSession>
 */
class CashSessionFactory extends Factory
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
            'kasir_id' => User::factory(),
            'opened_at' => now(),
            'closed_at' => null,
            'opening_balance' => fake()->numberBetween(0, 500_000),
            'expected_balance' => null,
            'actual_balance' => null,
            'difference_amount' => null,
            'status' => CashSession::STATUS_OPEN,
            'notes' => null,
        ];
    }
}
