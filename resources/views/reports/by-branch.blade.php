@extends('layouts.app')

@section('title', 'Penjualan per Cabang')

@section('content')
    <div class="max-w-4xl mx-auto">
        <h1 class="text-xl font-bold mb-4">Penjualan per Cabang</h1>
        <form method="GET" class="bg-white p-3 rounded shadow mb-4 flex flex-wrap gap-3 items-end text-sm">
            <div><label for="from" class="block text-xs text-gray-500">Dari</label><input id="from" type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="border-gray-300 rounded px-2 py-1"></div>
            <div><label for="to" class="block text-xs text-gray-500">Sampai</label><input id="to" type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="border-gray-300 rounded px-2 py-1"></div>
            <button class="bg-slate-700 text-white px-3 py-1 rounded">Terapkan</button>
            <a href="{{ url()->current() }}" class="text-xs text-gray-500 underline self-center">Reset</a>
        </form>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-4 text-sm">
            <div class="bg-white rounded shadow p-3"><div class="text-xs text-gray-500">Total Omzet</div><div class="text-xl font-bold">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</div></div>
            <div class="bg-white rounded shadow p-3"><div class="text-xs text-gray-500">Total Order</div><div class="text-xl font-bold">{{ number_format($totalOrders) }}</div></div>
        </div>
        <div class="bg-white rounded shadow overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50"><tr><th class="px-4 py-2 text-left">Cabang</th><th class="px-4 py-2 text-right">Order</th><th class="px-4 py-2 text-right">Omzet</th><th class="px-4 py-2 text-right">Rata-rata</th></tr></thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr class="border-t"><td class="px-4 py-2">{{ $row->branch_name }} <span class="text-xs text-gray-500">({{ $row->branch_code }})</span></td><td class="px-4 py-2 text-right">{{ number_format($row->order_count) }}</td><td class="px-4 py-2 text-right whitespace-nowrap">Rp {{ number_format($row->revenue, 0, ',', '.') }}</td><td class="px-4 py-2 text-right whitespace-nowrap">Rp {{ number_format($row->avg_order, 0, ',', '.') }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-6 text-center text-gray-500">Tidak ada data pada rentang ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
