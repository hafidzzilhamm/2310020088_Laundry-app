@extends('layouts.app')

@section('title', 'Penjualan per Layanan')

@section('content')
    <div class="max-w-5xl mx-auto">
        <h1 class="text-xl font-bold mb-4">Penjualan per Layanan</h1>
        @include('reports._filters')

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-4 text-sm">
            <div class="bg-white rounded shadow p-3"><div class="text-xs text-gray-500">Total Omzet</div><div class="text-xl font-bold">Rp {{ number_format($summary['revenue'], 0, ',', '.') }}</div></div>
            <div class="bg-white rounded shadow p-3"><div class="text-xs text-gray-500">Qty per Satuan</div><div class="font-semibold">
                @forelse($summary['qty_per_unit'] as $unit => $quantity)
                    {{ rtrim(rtrim(number_format($quantity, 3, '.', ','), '0'), '.') }} {{ $unit }}@if(! $loop->last) · @endif
                @empty
                    -
                @endforelse
            </div></div>
        </div>

        <div class="bg-white rounded shadow overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50"><tr><th class="px-4 py-2 text-left">Kategori</th><th class="px-4 py-2 text-left">Layanan</th><th class="px-4 py-2 text-center">Satuan</th><th class="px-4 py-2 text-right">Total Qty</th><th class="px-4 py-2 text-right">Order</th><th class="px-4 py-2 text-right">Omzet</th></tr></thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr class="border-t">
                            <td class="px-4 py-2 text-gray-600">{{ $row->category }}</td>
                            <td class="px-4 py-2">{{ $row->service_name }}</td>
                            <td class="px-4 py-2 text-center text-xs">{{ $row->unit }}</td>
                            <td class="px-4 py-2 text-right">{{ rtrim(rtrim(number_format((float) $row->total_qty, 3, '.', ','), '0'), '.') }}</td>
                            <td class="px-4 py-2 text-right">{{ number_format($row->order_count) }}</td>
                            <td class="px-4 py-2 text-right whitespace-nowrap">Rp {{ number_format($row->total_revenue, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">Tidak ada data pada rentang ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="text-xs text-gray-500 mt-2">Nama layanan mengikuti master data saat ini.</p>
    </div>
@endsection
