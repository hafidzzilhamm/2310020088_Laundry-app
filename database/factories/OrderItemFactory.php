<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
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
            'service_id' => Service::factory(),
            'service_name_snapshot' => fake()->words(2, true),
            'unit_snapshot' => 'pcs',
            'quantity' => '1.000',
            'unit_price' => 24000,
            'discount_amount' => 0,
            'additional_fee' => 0,
            'subtotal' => 24000,
            'status' => OrderItem::STATUS_RECEIVED,
            'item_notes' => null,
        ];
    }
}
