@extends('layouts.app')

@section('title', 'Tutup Kasir')

@section('content')
    <div class="max-w-lg mx-auto bg-white p-6 rounded shadow">
        <a href="{{ route('cash-sessions.index') }}" class="text-sm text-blue-600 hover:underline">← Sesi kas</a>
        <h1 class="text-xl font-bold mt-1">Tutup kasir</h1>
        <div class="text-xs text-gray-600 mb-4">Sesi #{{ $session->id }} · dibuka {{ $session->opened_at->format('d-m-Y H:i') }}</div>

        <div class="bg-slate-50 border rounded p-3 text-sm mb-4 space-y-1">
            <div class="flex justify-between"><span>Kas awal</span><span>Rp {{ number_format($session->opening_balance, 0, ',', '.') }}</span></div>
            <div class="flex justify-between"><span>Pembayaran tunai</span><span>Rp {{ number_format($cashIn, 0, ',', '.') }}</span></div>
            <div class="flex justify-between font-semibold border-t pt-1"><span>Expected (sistem)</span><span>Rp {{ number_format($expected, 0, ',', '.') }}</span></div>
        </div>

        <form method="POST" action="{{ route('cash-sessions.close', $session) }}" onsubmit="return confirm('Tutup kasir sekarang? Tindakan ini tidak bisa dibatalkan.')">
            @csrf
            <div class="space-y-3">
                <div>
                    <label for="actual_balance" class="block text-sm font-medium">Uang fisik di laci (Rp)</label>
                    <input id="actual_balance" type="number" name="actual_balance" required min="0" value="{{ old('actual_balance', $expected) }}" class="w-full border-gray-300 rounded text-right text-lg font-semibold" oninput="updateCashDifference(this.value)">
                    @error('actual_balance') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="text-sm bg-gray-50 rounded p-2">Selisih: <span id="differenceText" class="font-semibold">Rp 0</span></div>
                <div>
                    <label for="notes" class="block text-sm font-medium">Catatan (opsional)</label>
                    <textarea id="notes" name="notes" rows="2" maxlength="500" class="w-full border-gray-300 rounded">{{ old('notes') }}</textarea>
                    @error('notes') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="mt-4 flex gap-2">
                <button class="bg-red-600 text-white px-4 py-2 rounded text-sm">Tutup kasir</button>
                <a href="{{ route('cash-sessions.index') }}" class="px-4 py-2 rounded text-sm border">Batal</a>
            </div>
        </form>
    </div>

    <script>
        const expectedBalance = {{ Illuminate\Support\Js::from($expected) }};

        function updateCashDifference(value) {
            const difference = (Number(value) || 0) - expectedBalance;
            const element = document.getElementById('differenceText');
            const formattedAmount = Math.abs(difference).toLocaleString('id-ID');

            element.textContent = difference === 0
                ? 'Rp 0'
                : `${difference > 0 ? '+' : '−'}Rp ${formattedAmount}`;
            element.className = `font-semibold ${difference === 0
                ? 'text-green-700'
                : (difference > 0 ? 'text-blue-700' : 'text-red-700')}`;
        }

        updateCashDifference(document.getElementById('actual_balance').value);
    </script>
@endsection
