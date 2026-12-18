@extends('layouts.app')

@section('title', 'Sesi Kas')

@section('content')
    <div class="max-w-4xl mx-auto space-y-4">
        <h1 class="text-xl font-bold">Sesi Kas</h1>

        @if($errors->any())
            <div class="bg-red-100 border border-red-300 text-red-800 p-3 rounded text-sm">{{ $errors->first() }}</div>
        @endif

        @if($openSession)
            <section class="bg-blue-50 border border-blue-200 rounded p-4">
                <div class="flex flex-wrap justify-between gap-3">
                    <div>
                        <div class="text-xs uppercase text-blue-700">Sesi aktif</div>
                        <div class="text-lg font-bold font-mono">#{{ $openSession->id }}</div>
                        <div class="text-xs text-gray-700">Dibuka {{ $openSession->opened_at->format('d-m-Y H:i') }}</div>
                    </div>
                    <div class="text-sm"><div>Kas awal</div><div class="font-semibold">Rp {{ number_format($openSession->opening_balance, 0, ',', '.') }}</div></div>
                </div>
                <a href="{{ route('cash-sessions.close-form', $openSession) }}" class="inline-block mt-3 bg-red-600 text-white px-3 py-2 rounded text-sm">Tutup kasir</a>
            </section>
        @else
            <section class="bg-white rounded shadow p-4">
                <h2 class="font-semibold mb-2">Buka kasir</h2>
                <p class="text-xs text-gray-600 mb-3">Isi kas awal sebelum menerima pembayaran tunai.</p>
                <form method="POST" action="{{ route('cash-sessions.store') }}" class="flex flex-wrap gap-3 items-end">
                    @csrf
                    <div class="flex-1 min-w-48">
                        <label for="opening_balance" class="block text-sm font-medium">Kas awal (Rp)</label>
                        <input id="opening_balance" type="number" name="opening_balance" required min="0" value="{{ old('opening_balance', 0) }}" class="w-full border-gray-300 rounded">
                        @error('opening_balance') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <button class="bg-blue-600 text-white px-4 py-2 rounded text-sm">Buka kasir</button>
                </form>
            </section>
        @endif

        <section>
            <h2 class="font-semibold mb-2">Riwayat sesi (20 terakhir)</h2>
            <div class="bg-white rounded shadow overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50"><tr><th class="px-4 py-2 text-left">#</th><th class="px-4 py-2 text-left">Buka</th><th class="px-4 py-2 text-left">Tutup</th><th class="px-4 py-2 text-right">Kas awal</th><th class="px-4 py-2 text-right">Expected</th><th class="px-4 py-2 text-right">Fisik</th><th class="px-4 py-2 text-right">Selisih</th></tr></thead>
                    <tbody>
                        @forelse($history as $session)
                            <tr class="border-t">
                                <td class="px-4 py-2 font-mono text-xs">#{{ $session->id }}</td>
                                <td class="px-4 py-2 text-xs">{{ $session->opened_at->format('d-m H:i') }}</td>
                                <td class="px-4 py-2 text-xs">{{ $session->closed_at?->format('d-m H:i') }}</td>
                                <td class="px-4 py-2 text-right">Rp {{ number_format($session->opening_balance, 0, ',', '.') }}</td>
                                <td class="px-4 py-2 text-right">Rp {{ number_format($session->expected_balance, 0, ',', '.') }}</td>
                                <td class="px-4 py-2 text-right">Rp {{ number_format($session->actual_balance, 0, ',', '.') }}</td>
                                <td class="px-4 py-2 text-right font-semibold {{ $session->difference_amount === 0 ? 'text-green-700' : ($session->difference_amount > 0 ? 'text-blue-700' : 'text-red-700') }}">
                                    {{ $session->difference_amount === 0 ? 'cocok' : (($session->difference_amount > 0 ? '+' : '−').'Rp '.number_format(abs($session->difference_amount), 0, ',', '.')) }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-6 text-center text-gray-500">Belum ada riwayat sesi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
