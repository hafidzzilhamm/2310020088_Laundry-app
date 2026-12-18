<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(
        private PaymentNumberGenerator $numberGenerator,
        private CashSessionService $cashSessionService,
    ) {}

    /**
     * @param  array{payment_method_id: int|string, amount: int|string, idempotency_key: string, reference_number?: ?string, notes?: ?string}  $data
     */
    public function recordPayment(Order $order, array $data, int $userId): Payment
    {
        $key = $data['idempotency_key'];
        $existingPayment = Payment::query()->where('idempotency_key', $key)->first();

        if ($existingPayment) {
            return $this->paymentForOrder($existingPayment, $order);
        }

        try {
            return DB::transaction(function () use ($order, $data, $userId, $key): Payment {
                $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
                $existingPayment = Payment::query()->where('idempotency_key', $key)->first();

                if ($existingPayment) {
                    return $this->paymentForOrder($existingPayment, $lockedOrder);
                }

                if ($lockedOrder->status === Order::STATUS_CANCELLED) {
                    throw ValidationException::withMessages([
                        'amount' => 'Order dibatalkan; tidak dapat menerima pembayaran.',
                    ]);
                }

                $paymentMethod = PaymentMethod::query()
                    ->where('is_active', true)
                    ->find($data['payment_method_id']);

                if (! $paymentMethod) {
                    throw ValidationException::withMessages([
                        'payment_method_id' => 'Metode pembayaran tidak aktif atau tidak tersedia.',
                    ]);
                }

                $amount = (int) $data['amount'];
                $remaining = $lockedOrder->remainingAmount();

                if ($amount <= 0) {
                    throw ValidationException::withMessages([
                        'amount' => 'Nominal harus lebih dari nol.',
                    ]);
                }

                if ($remaining === 0) {
                    throw ValidationException::withMessages([
                        'amount' => 'Order ini sudah lunas.',
                    ]);
                }

                if ($amount > $remaining) {
                    throw ValidationException::withMessages([
                        'amount' => 'Nominal melebihi sisa tagihan (Rp '.number_format($remaining, 0, ',', '.').').',
                    ]);
                }

                $paymentNumber = $this->numberGenerator->generate($lockedOrder->branch_id);
                $cashSessionId = null;

                if ($paymentMethod->type === 'cash') {
                    $cashSessionId = $this->cashSessionService
                        ->requireOpenSession($lockedOrder->branch_id, $userId)
                        ->id;
                }

                $payment = Payment::query()->create([
                    'order_id' => $lockedOrder->id,
                    'branch_id' => $lockedOrder->branch_id,
                    'payment_method_id' => $paymentMethod->id,
                    'cash_session_id' => $cashSessionId,
                    'payment_number' => $paymentNumber,
                    'amount' => $amount,
                    'paid_at' => now(),
                    'reference_number' => $data['reference_number'] ?? null,
                    'status' => Payment::STATUS_SUCCESS,
                    'idempotency_key' => $key,
                    'notes' => $data['notes'] ?? null,
                    'received_by' => $userId,
                ]);

                $this->refreshPaymentStatus($lockedOrder);

                return $payment;
            }, attempts: 3);
        } catch (UniqueConstraintViolationException $exception) {
            $existingPayment = Payment::query()->where('idempotency_key', $key)->first();

            if (! $existingPayment) {
                throw $exception;
            }

            return $this->paymentForOrder($existingPayment, $order);
        }
    }

    public function refreshPaymentStatus(Order $order): void
    {
        $paidAmount = $order->paidAmount();
        $paymentStatus = match (true) {
            $paidAmount <= 0 => Order::PAYMENT_UNPAID,
            $paidAmount >= (int) $order->total_amount => Order::PAYMENT_PAID,
            default => Order::PAYMENT_PARTIAL,
        };

        if ($order->payment_status !== $paymentStatus) {
            $order->update(['payment_status' => $paymentStatus]);
        }
    }

    private function paymentForOrder(Payment $payment, Order $order): Payment
    {
        if ($payment->order_id !== $order->id) {
            throw ValidationException::withMessages([
                'idempotency_key' => 'Kunci pembayaran sudah digunakan untuk order lain.',
            ]);
        }

        return $payment;
    }
}
