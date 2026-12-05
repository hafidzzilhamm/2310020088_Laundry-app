<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\BranchServicePrice;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BranchServicePrice>
 */
class BranchServicePriceFactory extends Factory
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
            'service_id' => Service::factory(),
            'price' => fake()->numberBetween(5000, 100000),
            'effective_from' => now()->startOfDay(),
            'effective_until' => null,
        ];
    }
}
