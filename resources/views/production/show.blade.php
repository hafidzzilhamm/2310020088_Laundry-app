@extends('layouts.app')

@section('title', 'Produksi Order '.$order->order_number)

@section('content')
    <div class="max-w-5xl mx-auto space-y-4">
        <div class="flex flex-wrap justify-between items-center gap-3">
            <div>
                <a href="{{ route('production.index') }}" class="text-sm text-blue-600 hover:underline">← Papan produksi</a>
                <h1 class="text-xl font-bold font-mono">{{ $order->order_number }}</h1>
                <p class="text-xs text-gray-600">{{ $order->customer->name }} · Estimasi {{ $order->estimated_completion_at?->format('d-m-Y H:i') ?? '-' }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('orders.show', $order) }}" class="px-3 py-2 border rounded text-sm">Lihat order</a>
                @if($order->status === \App\Models\Order::STATUS_READY)
                    <form method="POST" action="{{ route('production.handover', $order) }}" onsubmit="return confirm('Serahkan order ini ke pelanggan?')">
                        @csrf
                        <button class="bg-green-600 text-white px-3 py-2 rounded text-sm">Serahkan ke pelanggan</button>
                    </form>
                @endif
            </div>
        </div>

        @if(session('success'))
            <div class="bg-green-100 border border-green-300 text-green-800 p-2 rounded text-sm">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="bg-red-100 border border-red-300 text-red-800 p-2 rounded text-sm">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="bg-red-100 border border-red-300 text-red-800 p-2 rounded text-sm">{{ $errors->first() }}</div>
        @endif

        <div class="space-y-4">
            @foreach($order->items as $item)
                @php($stages = $itemStages[$item->id] ?? [])
                @php($currentIndex = array_search($item->status, $stages, true))
                @php($next = $itemNext[$item->id] ?? null)
                @php($previous = $itemPrev[$item->id] ?? null)
                <section class="bg-white rounded shadow p-4 space-y-3">
                    <div class="flex flex-wrap justify-between items-start gap-3">
                        <div>
                            <h2 class="font-semibold">{{ $item->service_name_snapshot }}</h2>
                            <p class="text-xs text-gray-500">{{ rtrim(rtrim(number_format((float) $item->quantity, 3, '.', ','), '0'), '.') }} {{ $item->unit_snapshot }} · {{ $item->service->category->name ?? '-' }}</p>
                        </div>
                        <div class="flex gap-2">
                            @if($previous && ! in_array($order->status, [\App\Models\Order::STATUS_COMPLETED, \App\Models\Order::STATUS_CANCELLED], true))
                                <form method="POST" action="{{ route('production.regress', [$order, $item]) }}" onsubmit="const note = window.prompt('Catatan wajib saat memundurkan status:'); if (note === null || note.trim() === '') return false; this.elements.note.value = note; return true;">
                                    @csrf
                                    <input type="hidden" name="note" value="">
                                    <button class="text-xs px-3 py-1 border rounded hover:bg-gray-50">← {{ $stageLabels[$previous] ?? $previous }}</button>
                                </form>
                            @endif
                            @if($next && ! in_array($order->status, [\App\Models\Order::STATUS_COMPLETED, \App\Models\Order::STATUS_CANCELLED], true))
                                <form method="POST" action="{{ route('production.advance', [$order, $item]) }}">
                                    @csrf
                                    <button class="text-xs px-3 py-1 bg-blue-600 text-white rounded">{{ $stageLabels[$next] ?? $next }} →</button>
                                </form>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center gap-1 overflow-x-auto">
                        @foreach($stages as $index => $stage)
                            @php($done = $currentIndex !== false && $index < $currentIndex)
                            @php($active = $index === $currentIndex)
                            <div class="flex items-center shrink-0">
                                <span class="text-[10px] px-2 py-1 rounded whitespace-nowrap {{ $active ? 'bg-blue-600 text-white font-semibold' : ($done ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-500') }}">{{ $stageLabels[$stage] ?? $stage }}</span>
                                @if(! $loop->last)
                                    <span class="w-4 border-t-2 {{ $done ? 'border-green-400' : 'border-gray-200' }}"></span>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    @php($history = $histories[$item->id] ?? collect())
                    @if($history->isNotEmpty())
                        <div class="text-xs text-gray-600">
                            <h3 class="font-semibold text-gray-700 mb-1">Riwayat status</h3>
                            <ul class="space-y-1">
                                @foreach($history as $entry)
                                    <li>
                                        <time class="text-gray-500">{{ $entry->created_at->format('d-m-Y H:i') }}</time>
                                        — {{ $entry->changedBy->name }}:
                                        {{ $entry->from_status ? ($stageLabels[$entry->from_status] ?? $entry->from_status) : 'Awal' }}
                                        → <strong>{{ $stageLabels[$entry->to_status] ?? $entry->to_status }}</strong>
                                        @if($entry->note)<em class="text-gray-500">({{ $entry->note }})</em>@endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </section>
            @endforeach
        </div>
    </div>
@endsection
