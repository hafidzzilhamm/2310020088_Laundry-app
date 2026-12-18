@extends('layouts.app')

@section('title', 'Catat Pembayaran')

@section('content')
    <div class="max-w-xl mx-auto bg-white p-6 rounded shadow">
        <a href="{{ route('orders.show', $order) }}" class="text-sm text-blue-600 hover:underline">← Kembali ke order</a>
        <h1 class="text-xl font-bold mt-1">Catat Pembayaran</h1>
        <div class="text-sm text-gray-600 mb-4">
            Nota <span class="font-mono font-semibold">{{ $order->order_number }}</span>
            · {{ $order->customer->name }}
        </div>

        <div class="bg-slate-50 border rounded p-3 mb-4 text-sm space-y-1">
            <div class="flex justify-between"><span>Total</span><span>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span></div>
            <div class="flex justify-between"><span>Sudah dibayar</span><span>Rp {{ number_format($order->paidAmount(), 0, ',', '.') }}</span></div>
            <div class="flex justify-between font-semibold border-t pt-1"><span>Sisa tagihan</span><span>Rp {{ number_format($remaining, 0, ',', '.') }}</span></div>
        </div>

        @if($remaining === 0)
            <div class="bg-green-50 border border-green-200 text-green-800 p-3 rounded text-sm">Order ini sudah lunas.</div>
        @else
            <form method="POST" action="{{ route('payments.store', $order) }}">
                @csrf
                <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
                <div class="space-y-3">
                    <div>
                        <label for="payment_method_id" class="block text-sm font-medium">Metode pembayaran</label>
                        <select id="payment_method_id" name="payment_method_id" required class="w-full border-gray-300 rounded">
                            <option value="">-- pilih --</option>
                            @foreach($methods as $method)
                                <option value="{{ $method->id }}" @selected(old('payment_method_id') == $method->id)>{{ $method->name }} ({{ $method->type }})</option>
                            @endforeach
                        </select>
                        @error('payment_method_id') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                        @error('cash_session') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="amount" class="block text-sm font-medium">Nominal (Rp)</label>
                        <input id="amount" type="number" name="amount" required min="1" max="{{ $remaining }}" value="{{ old('amount', $remaining) }}" class="w-full border-gray-300 rounded text-right text-lg font-semibold">
                        @error('amount') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                        <p class="text-xs text-gray-500 mt-1">Isi penuh untuk pelunasan, atau lebih kecil untuk DP.</p>
                    </div>
                    <div>
                        <label for="reference_number" class="block text-sm font-medium">No. referensi (opsional)</label>
                        <input id="reference_number" type="text" name="reference_number" maxlength="100" value="{{ old('reference_number') }}" placeholder="Contoh: nomor transfer atau approval QRIS" class="w-full border-gray-300 rounded">
                        @error('reference_number') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="notes" class="block text-sm font-medium">Catatan (opsional)</label>
                        <textarea id="notes" name="notes" rows="2" maxlength="500" class="w-full border-gray-300 rounded">{{ old('notes') }}</textarea>
                        @error('notes') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="mt-4 flex gap-2">
                    <button class="bg-blue-600 text-white px-4 py-2 rounded text-sm hover:bg-blue-700">Simpan pembayaran</button>
                    <a href="{{ route('orders.show', $order) }}" class="px-4 py-2 rounded text-sm border">Batal</a>
                </div>
            </form>
        @endif
    </div>
@endsection
