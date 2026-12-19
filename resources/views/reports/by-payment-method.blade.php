@extends('layouts.app')

@section('title', 'Penerimaan per Metode Bayar')

@section('content')
    <div class="max-w-4xl mx-auto">
        <h1 class="text-xl font-bold mb-4">Penerimaan per Metode Bayar</h1>
        @include('reports._filters')

        <div class="bg-white rounded shadow p-3 mb-4 text-sm">
            <div class="text-xs text-gray-500">Total Kas Masuk</div>
            <div class="text-xl font-bold">Rp {{ number_format($total, 0, ',', '.') }}</div>
        </div>
        <div class="bg-white rounded shadow overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50"><tr><th class="px-4 py-2 text-left">Metode</th><th class="px-4 py-2 text-left">Tipe</th><th class="px-4 py-2 text-right">Transaksi</th><th class="px-4 py-2 text-right">Total</th></tr></thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr class="border-t"><td class="px-4 py-2">{{ $row->method_name }}</td><td class="px-4 py-2 text-xs text-gray-600">{{ $row->method_type }}</td><td class="px-4 py-2 text-right">{{ number_format($row->payment_count) }}</td><td class="px-4 py-2 text-right whitespace-nowrap">Rp {{ number_format($row->total, 0, ',', '.') }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-6 text-center text-gray-500">Tidak ada pembayaran sukses pada rentang ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
