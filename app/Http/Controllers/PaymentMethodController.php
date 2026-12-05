<?php

namespace App\Http\Controllers;

use App\Models\PaymentMethod;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaymentMethodController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $methods = PaymentMethod::query()->orderBy('sort_order')->orderBy('name')->paginate(20);

        return view('payment-methods.index', compact('methods'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('payment-methods.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        PaymentMethod::create($this->validated($request));

        return redirect()->route('payment-methods.index')->with('success', 'Metode pembayaran dibuat.');
    }

    /**
     * Display the specified resource.
     */
    /**
     * Show the form for editing the specified resource.
     */
    public function edit(PaymentMethod $paymentMethod)
    {
        return view('payment-methods.edit', ['method' => $paymentMethod]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, PaymentMethod $paymentMethod)
    {
        $paymentMethod->update($this->validated($request, $paymentMethod));

        return redirect()->route('payment-methods.index')->with('success', 'Metode pembayaran diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(PaymentMethod $paymentMethod)
    {
        $paymentMethod->delete();

        return back()->with('success', 'Metode pembayaran dihapus.');
    }

    private function validated(Request $request, ?PaymentMethod $method = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('payment_methods', 'code')->ignore($method?->id)],
            'name' => ['required', 'string', 'max:80'],
            'type' => ['required', Rule::in(PaymentMethod::TYPES)],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['nullable', 'boolean'],
        ]) + ['is_active' => $request->boolean('is_active')];
    }
}
