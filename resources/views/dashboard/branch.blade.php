@extends('layouts.app')

@section('title', 'Dashboard Cabang')

@section('content')
    <div class="max-w-6xl mx-auto space-y-4">
        <h1 class="text-xl font-bold">Dashboard {{ $activeBranch?->name }}</h1>
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-3 text-sm">
            <div class="bg-white rounded shadow p-3"><div class="text-xs text-gray-500">Order Hari Ini</div><div class="text-xl font-bold">{{ number_format($ordersToday) }}</div></div>
            <div class="bg-white rounded shadow p-3"><div class="text-xs text-gray-500">Omzet Hari Ini</div><div class="text-lg font-bold">Rp {{ number_format($revenueToday, 0, ',', '.') }}</div></div>
            <div class="bg-white rounded shadow p-3"><div class="text-xs text-gray-500">Dalam Proses</div><div class="text-xl font-bold">{{ number_format($inProcess) }}</div></div>
            <div class="bg-white rounded shadow p-3"><div class="text-xs text-gray-500">Siap Diambil</div><div class="text-xl font-bold">{{ number_format($ready) }}</div></div>
            <div class="bg-white rounded shadow p-3"><div class="text-xs text-gray-500">Belum Lunas</div><div class="text-xl font-bold">{{ number_format($unpaidCount) }}</div></div>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <section class="bg-white rounded shadow p-4"><div class="flex justify-between"><h2 class="font-semibold">Antrean Produksi</h2><a class="text-sm text-blue-700" href="{{ route('production.index') }}">Buka antrean</a></div><div class="mt-3 space-y-2">
                @forelse($productionQueue as $order)<a class="block border-t pt-2 text-sm" href="{{ route('orders.show', $order) }}"><span class="font-medium">{{ $order->order_number }}</span> · {{ $order->customer?->name }}<span class="float-right">{{ $order->statusLabel() }}</span></a>@empty<p class="text-sm text-gray-500">Antrean produksi kosong.</p>@endforelse
            </div></section>
            <section class="bg-white rounded shadow p-4"><div class="flex justify-between"><h2 class="font-semibold">Order Terbaru</h2><a class="text-sm text-blue-700" href="{{ route('orders.index') }}">Lihat semua</a></div><div class="mt-3 space-y-2">
                @forelse($recentOrders as $order)<a class="block border-t pt-2 text-sm" href="{{ route('orders.show', $order) }}"><span class="font-medium">{{ $order->order_number }}</span> · {{ $order->customer?->name }}<span class="float-right">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span></a>@empty<p class="text-sm text-gray-500">Belum ada order.</p>@endforelse
            </div></section>
            <section class="bg-white rounded shadow p-4"><h2 class="font-semibold">Sesi Kas</h2>@if($cashSession)<p class="text-sm mt-2">Sesi dibuka {{ $cashSession->opened_at?->format('d-m-Y H:i') }} dengan saldo awal Rp {{ number_format($cashSession->opening_balance, 0, ',', '.') }}.</p><a class="inline-block mt-2 text-sm text-blue-700" href="{{ route('cash-sessions.index') }}">Kelola sesi kas</a>@else<p class="text-sm text-gray-500 mt-2">Tidak ada sesi kas yang terbuka untuk akun ini.</p><a class="inline-block mt-2 text-sm text-blue-700" href="{{ route('cash-sessions.index') }}">Buka sesi kas</a>@endif</section>
            <section class="bg-white rounded shadow p-4"><h2 class="font-semibold">Laporan Cabang</h2><p class="text-sm text-gray-500 mt-2">Lihat penjualan dan piutang untuk cabang aktif.</p><a class="inline-block mt-2 text-sm text-blue-700" href="{{ route('reports.index') }}">Buka laporan</a></section>
        </div>
    </div>
@endsection
