<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Service;
use App\Models\User;
use App\Services\OrderNumberGenerator;
use App\Services\PricingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OrderSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $branch = Branch::query()->where('code', 'BJM')->first();
        $customer = Customer::query()->where('is_active', true)->first();
        $service = Service::query()->where('code', 'KIL-CS')->where('is_active', true)->first();
        $cashier = User::query()->where('email', 'kasir.bjm@laundry.test')->first();

        if (! $branch || ! $customer || ! $service || ! $cashier) {
            return;
        }

        DB::transaction(function () use ($branch, $customer, $service, $cashier): void {
            $price = app(PricingService::class)->priceFor($branch->id, $service->id);
            $subtotal = $price * 2;
            $order = Order::query()->create([
                'branch_id' => $branch->id,
                'customer_id' => $customer->id,
                'order_number' => app(OrderNumberGenerator::class)->generate($branch->id),
                'received_at' => now(),
                'estimated_completion_at' => now()->addHours($service->estimated_hours),
                'status' => Order::STATUS_RECEIVED,
                'payment_status' => Order::PAYMENT_UNPAID,
                'subtotal' => $subtotal,
                'total_amount' => $subtotal,
                'created_by' => $cashier->id,
            ]);

            $order->items()->create([
                'service_id' => $service->id,
                'service_name_snapshot' => $service->name,
                'unit_snapshot' => $service->unit,
                'quantity' => '2.000',
                'unit_price' => $price,
                'subtotal' => $subtotal,
                'status' => OrderItem::STATUS_RECEIVED,
            ]);
        });
    }
}
