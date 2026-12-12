<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderSequence;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\OrderSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class OrderCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_order_items_with_server_priced_snapshots_and_branch_number(): void
    {
        $this->actingKasir('BJM');
        $customer = Customer::query()->firstOrFail();
        $kiloan = Service::query()->where('code', 'KIL-CS')->firstOrFail();
        $kemeja = Service::query()->where('code', 'STN-KMJ')->firstOrFail();

        $response = $this->post(route('orders.store'), [
            'customer_id' => $customer->id,
            'items' => [
                ['service_id' => $kiloan->id, 'quantity' => '3', 'item_notes' => 'Pisahkan warna', 'unit_price' => 1, 'subtotal' => 1],
                ['service_id' => $kemeja->id, 'quantity' => '2'],
            ],
            'total_amount' => 1,
        ]);

        $order = Order::query()->firstOrFail();
        $response->assertRedirect(route('orders.show', $order));
        $this->assertSame('LDR-BJM-'.now()->format('Ymd').'-000001', $order->order_number);
        $this->assertSame(54000, $order->total_amount);
        $this->assertSame(Order::PAYMENT_UNPAID, $order->payment_status);
        $this->assertCount(2, $order->items);
        $this->assertSame('Cuci Setrika Kiloan', $order->items[0]->service_name_snapshot);
        $this->assertSame('kg', $order->items[0]->unit_snapshot);
        $this->assertSame(8000, $order->items[0]->unit_price);
        $this->assertSame('Pisahkan warna', $order->items[0]->item_notes);
        $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'subtotal' => 24000]);
    }

    public function test_old_order_price_remains_unchanged_after_master_price_changes(): void
    {
        $this->actingKasir('BJM');
        $customer = Customer::query()->firstOrFail();
        $service = Service::query()->where('code', 'KIL-CS')->firstOrFail();

        $this->createOrder($customer, $service, '3')->assertRedirect();
        $oldOrder = Order::query()->firstOrFail();
        $service->update(['base_price' => 15000]);
        $this->assertSame(24000, $oldOrder->fresh()->total_amount);
        $this->assertSame(8000, $oldOrder->items()->firstOrFail()->unit_price);

        $this->createOrder($customer, $service, '3')->assertRedirect();
        $this->assertSame(45000, Order::query()->latest('id')->firstOrFail()->total_amount);
    }

    public function test_uses_active_branch_price_when_creating_order(): void
    {
        $this->actingKasir('SMD');
        $customer = Customer::query()->firstOrFail();
        $service = Service::query()->where('code', 'KIL-CS')->firstOrFail();
        $this->createOrder($customer, $service, '3')->assertRedirect();

        $order = Order::query()->firstOrFail();
        $this->assertSame(26400, $order->total_amount);
        $this->assertSame(8800, $order->items()->firstOrFail()->unit_price);
    }

    public function test_rejects_quantity_below_service_minimum_and_rolls_back_sequence(): void
    {
        $this->actingKasir('BJM');
        $customer = Customer::query()->firstOrFail();
        $service = Service::query()->where('code', 'KIL-CS')->firstOrFail();
        $this->createOrder($customer, $service, '1')
            ->assertStatus(422)
            ->assertSeeText('Minimum untuk "Cuci Setrika Kiloan"');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_sequences', 0);
    }

    public function test_rejects_quantity_that_is_not_a_multiple_of_service_step(): void
    {
        $this->actingKasir('BJM');
        $customer = Customer::query()->firstOrFail();
        $service = Service::query()->where('code', 'KIL-CS')->firstOrFail();
        $this->createOrder($customer, $service, '2.25')
            ->assertStatus(422)
            ->assertSeeText('harus kelipatan 0.100 kg');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_rejects_inactive_service_without_creating_an_order(): void
    {
        $this->actingKasir('BJM');
        $customer = Customer::query()->firstOrFail();
        $service = Service::query()->where('code', 'KIL-CS')->firstOrFail();
        $service->update(['is_active' => false]);
        $this->createOrder($customer, $service, '3')->assertStatus(422)->assertSeeText('tidak tersedia');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_order_number_increments_with_each_successful_order(): void
    {
        $this->actingKasir('BJM');
        $customer = Customer::query()->firstOrFail();
        $service = Service::query()->where('code', 'KIL-CS')->firstOrFail();
        $this->createOrder($customer, $service, '2')->assertRedirect();
        $this->createOrder($customer, $service, '2')->assertRedirect();

        $this->assertSame([
            'LDR-BJM-'.now()->format('Ymd').'-000001',
            'LDR-BJM-'.now()->format('Ymd').'-000002',
        ], Order::query()->orderBy('id')->pluck('order_number')->all());
        $this->assertSame(2, OrderSequence::query()->firstOrFail()->last_number);
    }

    public function test_user_cannot_view_or_print_an_order_from_another_branch(): void
    {
        $this->actingKasir('BJM');
        $customer = Customer::query()->firstOrFail();
        $service = Service::query()->where('code', 'KIL-CS')->firstOrFail();
        $this->createOrder($customer, $service, '2')->assertRedirect();
        $order = Order::query()->firstOrFail();

        $this->actingKasir('SMD');
        $this->get(route('orders.show', $order))->assertForbidden();
        $this->get(route('orders.print', $order))->assertForbidden();
    }

    public function test_order_list_is_scoped_to_the_active_branch_for_cashiers(): void
    {
        $this->seed();
        $customer = Customer::query()->firstOrFail();
        $service = Service::query()->where('code', 'KIL-CS')->firstOrFail();
        $this->actAsKasir('BJM');
        $this->createOrder($customer, $service, '2')->assertRedirect();
        $this->actAsKasir('SMD');
        $this->createOrder($customer, $service, '2')->assertRedirect();

        $this->get(route('orders.index'))
            ->assertOk()
            ->assertViewHas('orders', fn (LengthAwarePaginator $orders): bool => $orders->count() === 1 && $orders->first()->branch->code === 'SMD');
    }

    public function test_order_form_shows_branch_specific_service_prices(): void
    {
        $this->actingKasir('SMD');
        $this->get(route('orders.create'))
            ->assertOk()
            ->assertSee('Samarinda')
            ->assertViewHas('services', fn (Collection $services): bool => $services->contains(
                fn (array $service): bool => $service['code'] === 'KIL-CS' && $service['price'] === 8800,
            ));
    }

    public function test_owner_can_filter_order_list_by_branch(): void
    {
        $this->seed();
        $customer = Customer::query()->firstOrFail();
        $service = Service::query()->where('code', 'KIL-CS')->firstOrFail();
        $this->actAsKasir('BJM');
        $this->createOrder($customer, $service, '2')->assertRedirect();
        $this->actAsKasir('SMD');
        $this->createOrder($customer, $service, '2')->assertRedirect();

        $owner = User::query()->where('email', 'owner@laundry.test')->firstOrFail();
        $smd = Branch::query()->where('code', 'SMD')->firstOrFail();
        $this->actingAs($owner);
        session(['active_branch_id' => Branch::query()->where('code', 'BJM')->value('id')]);

        $this->get(route('orders.index'))
            ->assertOk()
            ->assertViewHas('orders', fn (LengthAwarePaginator $orders): bool => $orders->total() === 2);
        $this->get(route('orders.index', ['branch_id' => $smd->id]))
            ->assertOk()
            ->assertViewHas('orders', fn (LengthAwarePaginator $orders): bool => $orders->total() === 1 && $orders->first()->branch_id === $smd->id);
    }

    public function test_optional_order_seeder_creates_a_snapshot_order(): void
    {
        $this->seed();
        $this->seed(OrderSeeder::class);

        $order = Order::query()->with('items')->firstOrFail();
        $this->assertSame('BJM', $order->branch->code);
        $this->assertSame(Order::PAYMENT_UNPAID, $order->payment_status);
        $this->assertSame(8000, $order->items->firstOrFail()->unit_price);
        $this->assertSame('Cuci Setrika Kiloan', $order->items->firstOrFail()->service_name_snapshot);
    }

    public function test_invalid_customer_is_rejected_before_order_creation(): void
    {
        $this->actingKasir('BJM');
        $service = Service::query()->where('code', 'KIL-CS')->firstOrFail();

        $this->post(route('orders.store'), [
            'customer_id' => 999999,
            'items' => [['service_id' => $service->id, 'quantity' => '2']],
        ])->assertRedirect()->assertSessionHasErrors('customer_id');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_order_routes_require_authentication(): void
    {
        $this->get(route('orders.index'))->assertRedirect(route('login'));
        $this->get(route('orders.create'))->assertRedirect(route('login'));
    }

    public function test_order_details_and_print_receipt_render_saved_snapshots(): void
    {
        $this->actingKasir('BJM');
        $customer = Customer::query()->firstOrFail();
        $service = Service::query()->where('code', 'KIL-CS')->firstOrFail();
        $this->createOrder($customer, $service, '2')->assertRedirect();
        $order = Order::query()->firstOrFail();

        $this->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Cuci Setrika Kiloan')
            ->assertSee('LDR-BJM-');
        $this->get(route('orders.print', $order))
            ->assertOk()
            ->assertSee('58mm auto')
            ->assertSee('Cuci Setrika Kiloan');
    }

    private function actingKasir(string $branchCode): User
    {
        $this->seed();
        $this->actAsKasir($branchCode);

        return auth()->user();
    }

    private function actAsKasir(string $branchCode): void
    {
        $user = User::query()->where('email', 'kasir.'.strtolower($branchCode).'@laundry.test')->firstOrFail();
        $branch = Branch::query()->where('code', $branchCode)->firstOrFail();
        $this->actingAs($user);
        session(['active_branch_id' => $branch->id]);
    }

    private function createOrder(Customer $customer, Service $service, string $quantity): TestResponse
    {
        return $this->post(route('orders.store'), [
            'customer_id' => $customer->id,
            'items' => [['service_id' => $service->id, 'quantity' => $quantity]],
        ]);
    }
}
