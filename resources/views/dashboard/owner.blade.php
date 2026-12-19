@extends('layouts.app')

@section('title', 'Dashboard Owner')

@section('content')
    <div class="max-w-6xl mx-auto space-y-4">
        <h1 class="text-xl font-bold">Dashboard Owner</h1>
        <form method="GET" class="bg-white p-3 rounded shadow flex flex-wrap gap-3 items-end text-sm">
            <div><label for="from" class="block text-xs text-gray-500">Dari</label><input id="from" type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="border-gray-300 rounded px-2 py-1"></div>
            <div><label for="to" class="block text-xs text-gray-500">Sampai</label><input id="to" type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="border-gray-300 rounded px-2 py-1"></div>
            <button class="bg-slate-700 text-white px-3 py-1 rounded">Terapkan</button>
        </form>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
            <div class="bg-white rounded shadow p-3"><div class="text-xs text-gray-500">Order</div><div class="text-xl font-bold">{{ number_format($totals->order_count) }}</div></div>
            <div class="bg-white rounded shadow p-3"><div class="text-xs text-gray-500">Omzet Akrual</div><div class="text-xl font-bold">Rp {{ number_format($totals->revenue, 0, ',', '.') }}</div></div>
            <div class="bg-white rounded shadow p-3"><div class="text-xs text-gray-500">Rata-rata Order</div><div class="text-xl font-bold">Rp {{ number_format($totals->avg_order, 0, ',', '.') }}</div></div>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <section class="bg-white rounded shadow p-4"><h2 class="font-semibold mb-3">Tren Omzet Harian</h2>
                <div class="space-y-2">
                    @forelse($dailyTrend as $day)
                        <div class="grid grid-cols-[5rem_1fr_auto] gap-3 items-center text-xs"><span>{{ \Illuminate\Support\Carbon::parse($day->date)->format('d-m') }}</span><div class="bg-gray-100 rounded h-4"><div class="bg-blue-600 rounded h-4" style="width: {{ $day->percentage }}%"></div></div><span class="whitespace-nowrap">Rp {{ number_format($day->revenue, 0, ',', '.') }}</span></div>
                    @empty
                        <p class="text-sm text-gray-500">Belum ada penjualan pada rentang ini.</p>
                    @endforelse
                </div>
            </section>
            <section class="bg-white rounded shadow overflow-x-auto"><h2 class="font-semibold p-4 pb-0">Ringkasan per Cabang</h2><table class="min-w-full text-sm"><thead class="bg-gray-50"><tr><th class="px-4 py-2 text-left">Cabang</th><th class="px-4 py-2 text-right">Order</th><th class="px-4 py-2 text-right">Omzet</th></tr></thead><tbody>
                @forelse($byBranch as $branch)
                    <tr class="border-t"><td class="px-4 py-2">{{ $branch->branch_name }}</td><td class="px-4 py-2 text-right">{{ number_format($branch->order_count) }}</td><td class="px-4 py-2 text-right">Rp {{ number_format($branch->revenue, 0, ',', '.') }}</td></tr>
                @empty
                    <tr><td colspan="3" class="px-4 py-4 text-center text-gray-500">Belum ada data.</td></tr>
                @endforelse
            </tbody></table></section>
            <section class="bg-white rounded shadow p-4"><h2 class="font-semibold mb-3">Status Order</h2><div class="space-y-2 text-sm">
                @forelse($byStatus as $status => $count)<div class="flex justify-between"><span>{{ \App\Models\Order::statusLabels()[$status] ?? $status }}</span><span class="font-semibold">{{ number_format($count) }}</span></div>@empty<p class="text-gray-500">Belum ada data.</p>@endforelse
            </div></section>
            <section class="bg-white rounded shadow p-4"><h2 class="font-semibold mb-3">Kas Masuk per Metode</h2><div class="space-y-2 text-sm">
                @forelse($byPaymentMethod as $method)<div class="flex justify-between gap-3"><span>{{ $method->method_name }}</span><span class="whitespace-nowrap">Rp {{ number_format($method->total, 0, ',', '.') }}</span></div>@empty<p class="text-gray-500">Belum ada pembayaran sukses.</p>@endforelse
            </div></section>
        </div>
    </div>
@endsection
