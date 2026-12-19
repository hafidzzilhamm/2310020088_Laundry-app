@extends('layouts.app')

@section('title', 'Laporan Piutang')

@section('content')
    <div class="max-w-5xl mx-auto">
        <h1 class="text-xl font-bold mb-4">Laporan Piutang</h1>
        <p class="text-sm text-gray-500 mb-4">Piutang menampilkan order aktif dengan pembayaran belum lunas.</p>
        <div class="bg-white rounded shadow p-3 mb-4">
            <div class="text-xs text-gray-500">Total Piutang</div>
            <div class="text-xl font-bold">Rp {{ number_format($totalRemaining, 0, ',', '.') }}</div>
        </div>
        <div class="bg-white rounded shadow overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50"><tr><th class="px-4 py-2 text-left">Order</th><th class="px-4 py-2 text-left">Pelanggan</th><th class="px-4 py-2 text-left">Tanggal</th><th class="px-4 py-2 text-right">Total</th><th class="px-4 py-2 text-right">Dibayar</th><th class="px-4 py-2 text-right">Sisa</th></tr></thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr class="border-t"><td class="px-4 py-2"><a class="text-blue-700 underline" href="{{ route('orders.show', $row) }}">{{ $row->order_number }}</a></td><td class="px-4 py-2">{{ $row->customer?->name ?? '-' }}</td><td class="px-4 py-2">{{ $row->received_at?->format('d-m-Y') }}</td><td class="px-4 py-2 text-right whitespace-nowrap">Rp {{ number_format($row->total_amount, 0, ',', '.') }}</td><td class="px-4 py-2 text-right whitespace-nowrap">Rp {{ number_format($row->paid_total ?? 0, 0, ',', '.') }}</td><td class="px-4 py-2 text-right whitespace-nowrap font-semibold">Rp {{ number_format($row->remaining, 0, ',', '.') }}</td></tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">Tidak ada piutang aktif.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
