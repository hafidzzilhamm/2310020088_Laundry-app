<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\CashSession;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentMethod;
use App\Models\Service;
use App\Models\User;
use App\Services\ItemStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_partial_payment_updates_the_order_balance_and_status(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 18)->setTime(9, 0));
        $cashier = $this->actingKasir('BJM');
        $this->openCashSession();
        $order = $this->createOrder();

        $this->recordPayment($order, 'CASH', 10000)->assertRedirect(route('orders.show', $order));

        $this->assertSame(Order::PAYMENT_PARTIAL, $order->fresh()->payment_status);
        $this->assertSame(10000, $order->fresh()->paidAmount());
        $this->assertSame(14000, $order->fresh()->remainingAmount());
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'received_by' => $cashier->id,
            'payment_number' => 'PAY-BJM-20261218-000001',
            'amount' => 10000,
        ]);
    }

    public function test_full_payment_marks_the_order_as_paid(): void
    {
        $this->actingKasir('BJM');
        $order = $this->createOrder();

        $this->recordPayment($order, 'QRIS', (int) $order->total_amount)->assertRedirect(route('orders.show', $order));

        $this->assertSame(Order::PAYMENT_PAID, $order->fresh()->payment_status);
        $this->assertTrue($order->fresh()->isFullyPaid());
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_payment_numbers_increment_for_each_payment_in_the_same_branch_and_day(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 18)->setTime(9, 0));
        $this->actingKasir('BJM');
        $firstOrder = $this->createOrder();
        $secondOrder = $this->createOrder();

        $this->recordPayment($firstOrder, 'QRIS', 1000)->assertRedirect();
        $this->recordPayment($secondOrder, 'QRIS', 1000)->assertRedirect();

        $this->assertDatabaseHas('payments', [
            'order_id' => $firstOrder->id,
            'payment_number' => 'PAY-BJM-20261218-000001',
        ]);
        $this->assertDatabaseHas('payments', [
            'order_id' => $secondOrder->id,
            'payment_number' => 'PAY-BJM-20261218-000002',
        ]);
    }

    public function test_idempotency_key_does_not_create_a_duplicate_payment(): void
    {
        $this->actingKasir('BJM');
        $order = $this->createOrder();
        $idempotencyKey = (string) Str::uuid();

        $this->recordPayment($order, 'QRIS', 10000, $idempotencyKey)->assertRedirect();
        $this->recordPayment($order, 'QRIS', 10000, $idempotencyKey)->assertRedirect();

        $this->assertDatabaseCount('payments', 1);
        $this->assertSame(10000, $order->fresh()->paidAmount());
    }

    public function test_overpayment_is_rejected_without_creating_a_payment(): void
    {
        $this->actingKasir('BJM');
        $order = $this->createOrder();

        $this->recordPayment($order, 'QRIS', (int) $order->total_amount + 1)
            ->assertRedirect()
            ->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('payments', 0);
        $this->assertSame(Order::PAYMENT_UNPAID, $order->fresh()->payment_status);
    }

    public function test_non_uuid_idempotency_key_is_rejected(): void
    {
        $this->actingKasir('BJM');
        $order = $this->createOrder();

        $this->recordPayment($order, 'QRIS', 10000, 'retry-key')
            ->assertRedirect()
            ->assertSessionHasErrors('idempotency_key');

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_cancelled_order_rejects_payment_without_changing_its_balance(): void
    {
        $this->actingKasir('BJM');
        $order = $this->createOrder();
        $order->update(['status' => Order::STATUS_CANCELLED]);

        $this->recordPayment($order, 'QRIS', 10000)
            ->assertRedirect()
            ->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('payments', 0);
        $this->assertSame(Order::PAYMENT_UNPAID, $order->fresh()->payment_status);
    }

    public function test_cash_payment_requires_an_open_session(): void
    {
        $this->actingKasir('BJM');
        $order = $this->createOrder();

        $this->recordPayment($order, 'CASH', 10000)
            ->assertRedirect()
            ->assertSessionHasErrors('cash_session');

        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('payment_sequences', 0);
    }

    public function test_non_cash_payment_does_not_require_an_open_session(): void
    {
        $this->actingKasir('BJM');
        $order = $this->createOrder();

        $this->recordPayment($order, 'QRIS', 10000)->assertRedirect();

        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'cash_session_id' => null,
            'amount' => 10000,
        ]);
    }

    public function test_closing_cash_session_records_expected_balance_and_difference(): void
    {
        $this->actingKasir('BJM');
        $session = $this->openCashSession(100000);
        $order = $this->createOrder();
        $this->recordPayment($order, 'CASH', (int) $order->total_amount)->assertRedirect();

        $this->post(route('cash-sessions.close', $session), [
            'actual_balance' => 123500,
            'notes' => 'Selisih uang kembalian',
        ])->assertRedirect(route('cash-sessions.index'));

        $this->assertSame(CashSession::STATUS_CLOSED, $session->fresh()->status);
        $this->assertSame(124000, $session->fresh()->expected_balance);
        $this->assertSame(123500, $session->fresh()->actual_balance);
        $this->assertSame(-500, $session->fresh()->difference_amount);
        $this->assertSame('Selisih uang kembalian', $session->fresh()->notes);
    }

    public function test_handover_requires_full_payment_and_succeeds_after_settlement(): void
    {
        $cashier = $this->actingKasir('BJM');
        $order = $this->createOrder();
        $this->moveToReady($order->items->firstOrFail(), $cashier->id);

        $this->post(route('production.handover', $order))
            ->assertRedirect()
            ->assertSessionHas('error', 'Order belum lunas. Catat pelunasan terlebih dahulu.');
        $this->assertSame(Order::STATUS_READY, $order->fresh()->status);

        $this->recordPayment($order, 'QRIS', (int) $order->total_amount)->assertRedirect();
        $this->post(route('production.handover', $order))
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('success');

        $this->assertSame(Order::STATUS_COMPLETED, $order->fresh()->status);
        $this->assertNotNull($order->fresh()->picked_up_at);
    }

    public function test_cash_session_can_only_be_closed_by_its_owner(): void
    {
        $this->actingKasir('BJM');
        $session = $this->openCashSession();
        $this->actingKasir('SMD');

        $this->post(route('cash-sessions.close', $session), ['actual_balance' => 100000])->assertForbidden();

        $this->assertSame(CashSession::STATUS_OPEN, $session->fresh()->status);
    }

    public function test_payment_endpoints_forbid_access_from_another_branch(): void
    {
        $this->actingKasir('BJM');
        $order = $this->createOrder();
        $this->actingKasir('SMD');

        $this->get(route('payments.create', $order))->assertForbidden();
        $this->recordPayment($order, 'QRIS', 10000)->assertForbidden();

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_cashier_cannot_open_a_second_cash_session_before_closing_the_first(): void
    {
        $this->actingKasir('BJM');
        $session = $this->openCashSession();

        $this->post(route('cash-sessions.store'), ['opening_balance' => 50000])
            ->assertRedirect()
            ->assertSessionHasErrors('opening_balance');

        $this->assertDatabaseCount('cash_sessions', 1);
        $this->assertSame(CashSession::STATUS_OPEN, $session->fresh()->status);
    }

    public function test_order_detail_renders_payment_summary_and_history(): void
    {
        $this->actingKasir('BJM');
        $order = $this->createOrder();
        $this->recordPayment($order, 'QRIS', 10000)->assertRedirect();

        $this->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Pembayaran')
            ->assertSee('Dibayar')
            ->assertSee('PAY-BJM-');
    }

    public function test_payment_and_cash_session_forms_render_for_the_active_cashier(): void
    {
        $this->actingKasir('BJM');
        $order = $this->createOrder();

        $this->get(route('payments.create', $order))
            ->assertOk()
            ->assertSee('idempotency_key')
            ->assertSee('QRIS');

        $session = $this->openCashSession();
        $this->get(route('cash-sessions.index'))
            ->assertOk()
            ->assertSee('Sesi aktif');
        $this->get(route('cash-sessions.close-form', $session))
            ->assertOk()
            ->assertSee('actual_balance')
            ->assertSee('Expected (sistem)');
    }

    public function test_payment_routes_require_authentication(): void
    {
        $this->get(route('cash-sessions.index'))->assertRedirect(route('login'));
        $this->get(route('payments.create', 1))->assertRedirect(route('login'));
    }

    private function actingKasir(string $branchCode): User
    {
        $this->seed();
        $user = User::query()->where('email', 'kasir.'.strtolower($branchCode).'@laundry.test')->firstOrFail();
        $branch = Branch::query()->where('code', $branchCode)->firstOrFail();
        $this->actingAs($user);
        session(['active_branch_id' => $branch->id]);

        return $user;
    }

    private function createOrder(int $quantity = 3): Order
    {
        $customer = Customer::query()->firstOrFail();
        $service = Service::query()->where('code', 'KIL-CS')->firstOrFail();

        $this->post(route('orders.store'), [
            'customer_id' => $customer->id,
            'items' => [['service_id' => $service->id, 'quantity' => $quantity]],
        ])->assertRedirect();

        return Order::query()->with('items')->latest('id')->firstOrFail();
    }

    private function openCashSession(int $openingBalance = 100000): CashSession
    {
        $this->post(route('cash-sessions.store'), ['opening_balance' => $openingBalance])
            ->assertRedirect(route('cash-sessions.index'));

        return CashSession::query()->where('kasir_id', auth()->id())
            ->where('status', CashSession::STATUS_OPEN)
            ->firstOrFail();
    }

    private function recordPayment(Order $order, string $methodCode, int $amount, ?string $key = null): TestResponse
    {
        $method = PaymentMethod::query()->where('code', $methodCode)->firstOrFail();

        return $this->post(route('payments.store', $order), [
            'payment_method_id' => $method->id,
            'amount' => $amount,
            'idempotency_key' => $key ?? (string) Str::uuid(),
        ]);
    }

    private function moveToReady(OrderItem $item, int $userId): void
    {
        $statusService = app(ItemStatusService::class);

        while (($nextStage = $statusService->nextStage($item->fresh())) !== null) {
            $statusService->transition($item->fresh(), $nextStage, null, $userId);
        }
    }
}
