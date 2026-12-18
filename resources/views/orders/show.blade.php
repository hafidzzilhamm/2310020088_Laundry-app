@extends('layouts.app')

@section('title', 'Detail Order')

@section('content')
    <div class="max-w-5xl mx-auto space-y-4">
        <div class="flex flex-wrap justify-between items-center gap-3">
            <div>
                <a href="{{ route('orders.index') }}" class="text-sm text-blue-600 hover:underline">← Kembali ke daftar</a>
                <h1 class="text-xl font-bold font-mono">{{ $order->order_number }}</h1>
            </div>
            <a href="{{ route('orders.print', $order) }}" target="_blank" rel="noopener" class="bg-slate-700 text-white px-3 py-2 rounded text-sm">Cetak nota</a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <section class="bg-white rounded shadow p-4 md:col-span-2 space-y-2">
                <h2 class="font-semibold">Pelanggan</h2>
                <div class="text-sm font-medium">{{ $order->customer->name }}</div>
                <div class="text-sm text-gray-600">{{ $order->customer->phone }}</div>
                @if($order->customer->address)<div class="text-sm text-gray-600">{{ $order->customer->address }}</div>@endif
                @if($order->notes)<div class="pt-2 text-sm"><div class="text-xs uppercase text-gray-500">Catatan order</div>{{ $order->notes }}</div>@endif
            </section>
            <section class="bg-white rounded shadow p-4">
                <h2 class="font-semibold mb-2">Info order</h2>
                <dl class="text-sm space-y-2">
                    <div class="flex justify-between gap-3"><dt class="text-gray-500">Cabang</dt><dd>{{ $order->branch->name }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-gray-500">Kasir</dt><dd>{{ $order->createdBy->name }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-gray-500">Diterima</dt><dd>{{ $order->received_at->format('d-m-Y H:i') }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-gray-500">Estimasi</dt><dd>{{ $order->estimated_completion_at?->format('d-m-Y H:i') ?? '-' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-gray-500">Status</dt><dd>{{ $order->statusLabel() }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-gray-500">Pembayaran</dt><dd>{{ $order->payment_status }}</dd></div>
                </dl>
            </section>
        </div>

        <section class="bg-white rounded shadow p-4 space-y-3">
            <div class="flex flex-wrap justify-between items-center gap-2">
                <h2 class="font-semibold">Pembayaran</h2>
                @if($order->remainingAmount() > 0 && $order->status !== \App\Models\Order::STATUS_CANCELLED)
                    <a href="{{ route('payments.create', $order) }}" class="bg-blue-600 text-white text-sm px-3 py-1 rounded">+ Catat pembayaran</a>
                @endif
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
                <div><div class="text-xs text-gray-500">Total</div><div class="font-semibold">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</div></div>
                <div><div class="text-xs text-gray-500">Dibayar</div><div class="font-semibold text-green-700">Rp {{ number_format($order->paidAmount(), 0, ',', '.') }}</div></div>
                <div><div class="text-xs text-gray-500">Sisa</div><div class="font-semibold {{ $order->remainingAmount() > 0 ? 'text-red-700' : 'text-gray-500' }}">Rp {{ number_format($order->remainingAmount(), 0, ',', '.') }}</div></div>
            </div>
            @if($order->payments->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs">
                        <thead class="bg-gray-50"><tr><th class="px-2 py-2 text-left">No. pembayaran</th><th class="px-2 py-2 text-left">Metode</th><th class="px-2 py-2 text-right">Nominal</th><th class="px-2 py-2 text-left">Waktu</th><th class="px-2 py-2 text-left">Kasir</th></tr></thead>
                        <tbody>
                            @foreach($order->payments->sortBy('paid_at') as $payment)
                                <tr class="border-t">
                                    <td class="px-2 py-2 font-mono">{{ $payment->payment_number }}</td>
                                    <td class="px-2 py-2">{{ $payment->paymentMethod->name }}</td>
                                    <td class="px-2 py-2 text-right whitespace-nowrap">Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                                    <td class="px-2 py-2 whitespace-nowrap">{{ $payment->paid_at->format('d-m-Y H:i') }}</td>
                                    <td class="px-2 py-2">{{ $payment->receivedBy?->name ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="text-xs text-gray-500">Belum ada pembayaran.</div>
            @endif
        </section>

        <section class="bg-white rounded shadow p-4 space-y-3">
            <div class="flex justify-between items-center gap-3">
                <h2 class="font-semibold">Status produksi</h2>
                <a href="{{ route('production.show', $order) }}" class="text-sm text-blue-600 underline">Kelola produksi</a>
            </div>
            <div class="space-y-3">
                @foreach($order->items as $item)
                    @php($progress = $itemProgress[$item->id])
                    <div class="flex flex-col md:flex-row md:items-center gap-3 text-xs">
                        <div class="md:w-56 shrink-0">
                            <div class="font-medium">{{ $item->service_name_snapshot }}</div>
                            <div class="text-gray-500">{{ rtrim(rtrim(number_format((float) $item->quantity, 3, '.', ','), '0'), '.') }} {{ $item->unit_snapshot }}</div>
                        </div>
                        <div class="flex gap-1 overflow-x-auto flex-1">
                            @foreach($progress['stages'] as $index => $stage)
                                <span class="text-[10px] px-2 py-1 rounded whitespace-nowrap {{ $index === $progress['current_index'] ? 'bg-blue-600 text-white font-semibold' : ($index < $progress['current_index'] ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-500') }}">
                                    {{ \App\Services\ItemStatusService::LABELS[$stage] ?? $stage }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <div class="bg-white rounded shadow overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50"><tr><th class="px-4 py-3 text-left">Layanan</th><th class="px-4 py-3 text-right">Qty</th><th class="px-4 py-3 text-right">Harga</th><th class="px-4 py-3 text-right">Subtotal</th><th class="px-4 py-3 text-left">Catatan</th></tr></thead>
                <tbody>
                    @foreach($order->items as $item)
                        <tr class="border-t">
                            <td class="px-4 py-3">{{ $item->service_name_snapshot }}<div class="text-xs text-gray-500">{{ $item->unit_snapshot }}</div></td>
                            <td class="px-4 py-3 text-right">{{ rtrim(rtrim(number_format((float) $item->quantity, 3, '.', ','), '0'), '.') }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-gray-600">{{ $item->item_notes ?: '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="border-t bg-gray-50">
                    <tr><td colspan="3" class="px-4 py-2 text-right">Subtotal</td><td class="px-4 py-2 text-right">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</td><td></td></tr>
                    <tr><td colspan="3" class="px-4 py-2 text-right font-semibold">Total</td><td class="px-4 py-2 text-right font-bold">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td><td></td></tr>
                </tfoot>
            </table>
        </div>
    </div>
@endsection
