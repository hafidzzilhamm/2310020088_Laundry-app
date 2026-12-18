<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePaymentRequest;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Services\BranchContext;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(
        private BranchContext $branchContext,
        private PaymentService $paymentService,
    ) {}

    public function create(Order $order): View|RedirectResponse
    {
        $this->guardOrderAccess($order);

        if ($order->status === Order::STATUS_CANCELLED) {
            return redirect()->route('orders.show', $order)
                ->with('error', 'Order dibatalkan; tidak dapat menerima pembayaran.');
        }

        $order->load(['customer', 'payments.paymentMethod', 'payments.receivedBy']);

        return view('payments.create', [
            'order' => $order,
            'remaining' => $order->remainingAmount(),
            'methods' => PaymentMethod::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function store(StorePaymentRequest $request, Order $order): RedirectResponse
    {
        $this->guardOrderAccess($order);

        try {
            $payment = $this->paymentService->recordPayment(
                $order,
                $request->validated(),
                (int) $request->user()->id,
            );
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors())->withInput();
        }

        return redirect()->route('orders.show', $order)
            ->with('success', 'Pembayaran '.$payment->payment_number.' sebesar Rp '
                .number_format($payment->amount, 0, ',', '.').' berhasil dicatat.');
    }

    private function guardOrderAccess(Order $order): void
    {
        abort_unless($this->branchContext->userCanAccess($order->branch_id), 403, 'Anda tidak memiliki akses ke order ini.');
    }
}
