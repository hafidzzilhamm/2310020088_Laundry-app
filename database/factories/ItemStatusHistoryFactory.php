<?php

namespace Database\Factories;

use App\Models\ItemStatusHistory;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ItemStatusHistory>
 */
class ItemStatusHistoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_item_id' => OrderItem::factory()->state(['status' => OrderItem::STATUS_WASHING]),
            'from_status' => OrderItem::STATUS_RECEIVED,
            'to_status' => OrderItem::STATUS_WASHING,
            'note' => fake()->optional()->sentence(),
            'changed_by' => User::factory(),
            'created_at' => now(),
        ];
    }
}
