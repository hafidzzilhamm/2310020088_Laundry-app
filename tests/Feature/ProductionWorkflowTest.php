<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentMethod;
use App\Models\Role;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Services\ItemStatusService;
use Database\Seeders\ItemStatusHistorySeeder;
use Database\Seeders\ServiceCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProductionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_advance_moves_item_and_records_actor_in_history(): void
    {
        $cashier = $this->actingKasir('BJM');
        $order = $this->createOrder(['KIL-CS' => '3']);
        $item = $order->items->firstOrFail();

        $this->post(route('production.advance', [$order, $item]), ['note' => ''])->assertRedirect();

        $this->assertSame(OrderItem::STATUS_WASHING, $item->fresh()->status);
        $this->assertSame(Order::STATUS_IN_PROCESS, $order->fresh()->status);
        $this->assertDatabaseHas('item_status_histories', [
            'order_item_id' => $item->id,
            'from_status' => OrderItem::STATUS_RECEIVED,
            'to_status' => OrderItem::STATUS_WASHING,
            'changed_by' => $cashier->id,
        ]);
    }

    public function test_production_board_places_each_order_item_in_its_current_stage(): void
    {
        $this->actingKasir('BJM');
        $order = $this->createOrder([
            'KIL-CS' => '3',
            'STN-KMJ' => '2',
            'SPT-DC' => '1',
        ]);

        $this->post(route('production.advance', [$order, $order->items[1]]))->assertRedirect();

        $this->get(route('production.index'))
            ->assertOk()
            ->assertViewHas('board', function (array $board): bool {
                return count($board[OrderItem::STATUS_RECEIVED]) === 2
                    && count($board[OrderItem::STATUS_ITEM_CHECK]) === 1;
            });
    }

    public function test_category_stages_differ_for_kiloan_and_single_item_services(): void
    {
        $this->actingKasir('BJM');
        $order = $this->createOrder(['KIL-CS' => '3', 'STN-KMJ' => '2']);
        $statusService = app(ItemStatusService::class);

        $this->assertSame([
            'received', 'washing', 'drying', 'ironing', 'packing', 'quality_check', 'ready',
        ], $statusService->stagesFor($order->items[0]));
        $this->assertSame([
            'received', 'item_check', 'washing', 'ironing', 'packing', 'quality_check', 'ready',
        ], $statusService->stagesFor($order->items[1]));
    }

    public function test_regress_requires_a_note_and_records_the_reason(): void
    {
        $cashier = $this->actingKasir('BJM');
        $order = $this->createOrder(['KIL-CS' => '3']);
        $item = $order->items->firstOrFail();
        $this->post(route('production.advance', [$order, $item]))->assertRedirect();

        $this->post(route('production.regress', [$order, $item]))
            ->assertRedirect()
            ->assertSessionHasErrors('note');
        $this->assertSame(OrderItem::STATUS_WASHING, $item->fresh()->status);
        $this->assertDatabaseCount('item_status_histories', 1);

        $this->post(route('production.regress', [$order, $item]), ['note' => 'Salah klik'])->assertRedirect();
        $this->assertSame(OrderItem::STATUS_RECEIVED, $item->fresh()->status);
        $this->assertDatabaseHas('item_status_histories', [
            'order_item_id' => $item->id,
            'from_status' => OrderItem::STATUS_WASHING,
            'to_status' => OrderItem::STATUS_RECEIVED,
            'note' => 'Salah klik',
            'changed_by' => $cashier->id,
        ]);
    }

    public function test_invalid_stage_jump_is_rejected_without_writing_history(): void
    {
        $this->actingKasir('BJM');
        $order = $this->createOrder(['KIL-CS' => '3']);
        $item = $order->items->firstOrFail();

        try {
            app(ItemStatusService::class)->transition($item, OrderItem::STATUS_READY);
            $this->fail('A skipped stage should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }

        $this->assertSame(OrderItem::STATUS_RECEIVED, $item->fresh()->status);
        $this->assertSame(Order::STATUS_RECEIVED, $order->fresh()->status);
        $this->assertDatabaseCount('item_status_histories', 0);
    }

    public function test_order_becomes_ready_only_after_all_items_reach_ready(): void
    {
        $cashier = $this->actingKasir('BJM');
        $order = $this->createOrder(['KIL-CS' => '3', 'STN-KMJ' => '2']);
        $statusService = app(ItemStatusService::class);
        $items = $order->items;

        $this->moveToReady($items[0], $statusService, $cashier->id);
        $this->assertSame(Order::STATUS_IN_PROCESS, $order->fresh()->status);

        $this->moveToReady($items[1], $statusService, $cashier->id);
        $this->assertSame(Order::STATUS_READY, $order->fresh()->status);
        $this->assertSame(OrderItem::STATUS_READY, $items[0]->fresh()->status);
        $this->assertSame(OrderItem::STATUS_READY, $items[1]->fresh()->status);
    }

    public function test_refresh_keeps_completed_and_cancelled_orders_terminal(): void
    {
        $this->actingKasir('BJM');
        $order = $this->createOrder(['KIL-CS' => '3']);

        $order->update(['status' => Order::STATUS_COMPLETED]);
        app(ItemStatusService::class)->refreshOrderStatus($order);
        $this->assertSame(Order::STATUS_COMPLETED, $order->fresh()->status);

        $order->update(['status' => Order::STATUS_CANCELLED]);
        app(ItemStatusService::class)->refreshOrderStatus($order);
        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);
    }

    public function test_handover_is_rejected_until_every_item_is_ready(): void
    {
        $this->actingKasir('BJM');
        $order = $this->createOrder(['KIL-CS' => '3', 'STN-KMJ' => '2']);
        $this->moveToReady($order->items->firstOrFail(), app(ItemStatusService::class), auth()->id());

        $this->post(route('production.handover', $order))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(Order::STATUS_IN_PROCESS, $order->fresh()->status);
        $this->assertNull($order->fresh()->picked_up_at);
    }

    public function test_handover_completes_an_order_after_all_items_are_ready(): void
    {
        $cashier = $this->actingKasir('BJM');
        $order = $this->createOrder(['KIL-CS' => '3']);
        $this->moveToReady($order->items->firstOrFail(), app(ItemStatusService::class), $cashier->id);
        $this->assertSame(Order::STATUS_READY, $order->fresh()->status);

        $paymentMethod = PaymentMethod::query()->where('code', 'QRIS')->firstOrFail();
        $this->post(route('payments.store', $order), [
            'payment_method_id' => $paymentMethod->id,
            'amount' => $order->total_amount,
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect(route('orders.show', $order));

        $this->post(route('production.handover', $order))
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('success');

        $this->assertSame(Order::STATUS_COMPLETED, $order->fresh()->status);
        $this->assertNotNull($order->fresh()->completed_at);
        $this->assertNotNull($order->fresh()->picked_up_at);
        $this->get(route('production.index'))
            ->assertViewHas('board', fn (array $board): bool => array_sum(array_map('count', $board)) === 0);
    }

    public function test_production_order_and_board_are_scoped_to_active_branch(): void
    {
        $this->seed();
        $this->actAsKasir('BJM');
        $order = $this->createOrder(['KIL-CS' => '3']);

        $this->actAsKasir('SMD');
        $this->get(route('production.show', $order))->assertForbidden();
        $this->get(route('production.index'))
            ->assertOk()
            ->assertViewHas('board', fn (array $board): bool => array_sum(array_map('count', $board)) === 0);
    }

    public function test_item_action_cannot_target_an_item_from_a_different_order(): void
    {
        $this->actingKasir('BJM');
        $firstOrder = $this->createOrder(['KIL-CS' => '3']);
        $secondOrder = $this->createOrder(['STN-KMJ' => '2']);

        $this->post(route('production.advance', [$firstOrder, $secondOrder->items->firstOrFail()]))->assertNotFound();
        $this->assertDatabaseCount('item_status_histories', 0);
    }

    public function test_unlisted_role_cannot_advance_production_status(): void
    {
        $this->actingKasir('BJM');
        $order = $this->createOrder(['KIL-CS' => '3']);
        $item = $order->items->firstOrFail();
        $branch = Branch::query()->where('code', 'BJM')->firstOrFail();
        $guestRole = Role::query()->create(['name' => 'guest']);
        $guest = User::factory()->create(['role_id' => $guestRole->id, 'is_active' => true]);
        $guest->branches()->attach($branch, ['is_default' => true]);
        $this->actingAs($guest);
        session(['active_branch_id' => $branch->id]);

        $this->post(route('production.advance', [$order, $item]))->assertForbidden();
        $this->assertSame(OrderItem::STATUS_RECEIVED, $item->fresh()->status);
        $this->assertDatabaseCount('item_status_histories', 0);
    }

    public function test_order_detail_renders_item_progress_and_status_history(): void
    {
        $cashier = $this->actingKasir('BJM');
        $order = $this->createOrder(['KIL-CS' => '3']);
        $item = $order->items->firstOrFail();
        $this->post(route('production.advance', [$order, $item]), ['note' => 'Mulai proses'])->assertRedirect();

        $this->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Status produksi')
            ->assertSee('Dicuci');
        $this->get(route('production.show', $order))
            ->assertOk()
            ->assertSee('Riwayat status')
            ->assertSee($cashier->name)
            ->assertSee('Mulai proses');
    }

    public function test_history_seeder_creates_initial_history_once_for_existing_items(): void
    {
        $this->actingKasir('BJM');
        $order = $this->createOrder(['KIL-CS' => '3']);

        $this->seed(ItemStatusHistorySeeder::class);
        $this->seed(ItemStatusHistorySeeder::class);

        $this->assertDatabaseCount('item_status_histories', 1);
        $this->assertDatabaseHas('item_status_histories', [
            'order_item_id' => $order->items->firstOrFail()->id,
            'from_status' => null,
            'to_status' => OrderItem::STATUS_RECEIVED,
            'changed_by' => $order->created_by,
        ]);
    }

    public function test_category_seeder_adds_stages_without_reactivating_an_inactive_category(): void
    {
        $this->seed();
        $category = ServiceCategory::query()->where('name', 'Kiloan')->firstOrFail();
        $category->update(['is_active' => false]);

        $this->seed(ServiceCategorySeeder::class);

        $this->assertFalse($category->fresh()->is_active);
        $this->assertSame('washing', $category->fresh()->production_stages[1]);
    }

    public function test_production_routes_require_authentication(): void
    {
        $this->get(route('production.index'))->assertRedirect(route('login'));
        $this->get(route('production.show', 1))->assertRedirect(route('login'));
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

    /**
     * @param  array<string, int|float|string>  $serviceQuantities
     */
    private function createOrder(array $serviceQuantities): Order
    {
        $customer = Customer::query()->firstOrFail();
        $services = Service::query()->whereIn('code', array_keys($serviceQuantities))->get()->keyBy('code');
        $items = [];

        foreach ($serviceQuantities as $code => $quantity) {
            $items[] = [
                'service_id' => $services->get($code)->id,
                'quantity' => (string) $quantity,
            ];
        }

        $this->post(route('orders.store'), [
            'customer_id' => $customer->id,
            'items' => $items,
        ])->assertRedirect();

        return Order::query()->with('items')->latest('id')->firstOrFail();
    }

    private function moveToReady(OrderItem $item, ItemStatusService $statusService, int $userId): void
    {
        while (($next = $statusService->nextStage($item->fresh())) !== null) {
            $statusService->transition($item->fresh(), $next, null, $userId);
        }
    }
}
