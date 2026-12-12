@extends('layouts.app')

@section('title', 'Daftar Order')

@section('content')
    <div class="max-w-6xl mx-auto space-y-4">
        <div class="flex flex-wrap justify-between items-center gap-3">
            <h1 class="text-xl font-bold">Daftar Order</h1>
            <a href="{{ route('orders.create') }}" class="bg-blue-600 text-white text-sm px-3 py-2 rounded hover:bg-blue-700">+ Order baru</a>
        </div>

        <form method="GET" class="bg-white p-4 rounded shadow flex flex-wrap items-end gap-3 text-sm">
            <div class="space-y-1">
                <label for="q" class="block">Cari nota/pelanggan</label>
                <input id="q" type="text" name="q" value="{{ request('q') }}" class="border-gray-300 rounded px-2 py-1" placeholder="No. nota atau nama">
            </div>
            @if(auth()->user()->isOwner())
                <div class="space-y-1">
                    <label for="branch_id" class="block">Cabang</label>
                    <select id="branch_id" name="branch_id" class="border-gray-300 rounded px-2 py-1">
                        <option value="">Semua cabang</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" @selected((string) request('branch_id') === (string) $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="space-y-1">
                <label for="status" class="block">Status</label>
                <select id="status" name="status" class="border-gray-300 rounded px-2 py-1">
                    <option value="">Semua status</option>
                    @foreach($statusLabels as $key => $label)
                        <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="space-y-1">
                <label for="from" class="block">Dari tanggal</label>
                <input id="from" type="date" name="from" value="{{ request('from') }}" class="border-gray-300 rounded px-2 py-1">
            </div>
            <div class="space-y-1">
                <label for="to" class="block">Sampai tanggal</label>
                <input id="to" type="date" name="to" value="{{ request('to') }}" class="border-gray-300 rounded px-2 py-1">
            </div>
            <button class="bg-slate-700 text-white px-3 py-2 rounded">Filter</button>
            @if(request()->hasAny(['q', 'status', 'from', 'to', 'branch_id']))
                <a href="{{ route('orders.index') }}" class="text-blue-600 underline">Reset</a>
            @endif
        </form>

        <div class="bg-white rounded shadow overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left">No. nota</th>
                        <th class="px-4 py-3 text-left">Pelanggan</th>
                        <th class="px-4 py-3 text-right">Total</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-left">Diterima</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                        <tr class="border-t">
                            <td class="px-4 py-3 font-mono text-xs whitespace-nowrap">{{ $order->order_number }}</td>
                            <td class="px-4 py-3">{{ $order->customer->name }}<div class="text-xs text-gray-500">{{ $order->customer->phone }}</div></td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-center"><span class="text-xs px-2 py-1 rounded bg-slate-100">{{ $order->statusLabel() }}</span></td>
                            <td class="px-4 py-3 text-xs text-gray-600 whitespace-nowrap">{{ $order->received_at->format('d-m-Y H:i') }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                <a href="{{ route('orders.show', $order) }}" class="text-blue-600 hover:underline">Lihat</a>
                                <a href="{{ route('orders.print', $order) }}" target="_blank" rel="noopener" class="text-slate-700 hover:underline">Cetak</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">Belum ada order.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $orders->links() }}
    </div>
@endsection
