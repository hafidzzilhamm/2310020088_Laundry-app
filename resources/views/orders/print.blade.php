<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nota {{ $order->order_number }}</title>
    <style>
        * { box-sizing: border-box; }
        body { width: 58mm; margin: 0 auto; padding: 2mm; color: #000; font-family: 'Courier New', Courier, monospace; font-size: 11px; }
        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: bold; }
        .hr { margin: 4px 0; border-top: 1px dashed #000; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 0; vertical-align: top; }
        .meta, .items td { font-size: 10px; }
        .actions { margin: 10px 0; text-align: center; }
        .actions button { padding: 6px 12px; font-size: 12px; }
        @media print {
            body { width: 58mm; padding: 0; }
            .actions { display: none; }
            @page { size: 58mm auto; margin: 0; }
        }
    </style>
</head>
<body>
    <div class="actions"><button type="button" onclick="window.print()">Cetak nota</button></div>
    <div class="center">
        <div class="bold" style="font-size: 13px">{{ $order->branch->name }}</div>
        <div>{{ $order->branch->address }}</div>
        <div>Telp: {{ $order->branch->phone }}</div>
    </div>
    <div class="hr"></div>
    <table class="meta">
        <tr><td>Nota</td><td class="right">{{ $order->order_number }}</td></tr>
        <tr><td>Tanggal</td><td class="right">{{ $order->received_at->format('d-m-Y H:i') }}</td></tr>
        <tr><td>Kasir</td><td class="right">{{ $order->createdBy->name }}</td></tr>
        <tr><td>Pelanggan</td><td class="right">{{ $order->customer->name }}</td></tr>
        <tr><td>Telp</td><td class="right">{{ $order->customer->phone }}</td></tr>
    </table>
    <div class="hr"></div>
    <table class="items">
        @foreach($order->items as $item)
            <tr><td colspan="2" class="bold">{{ $item->service_name_snapshot }}</td></tr>
            <tr>
                <td>{{ rtrim(rtrim(number_format((float) $item->quantity, 3, '.', ','), '0'), '.') }} {{ $item->unit_snapshot }} × Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                <td class="right">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
            </tr>
            @if($item->item_notes)<tr><td colspan="2"><em>{{ $item->item_notes }}</em></td></tr>@endif
        @endforeach
    </table>
    <div class="hr"></div>
    <table>
        <tr><td>Subtotal</td><td class="right">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</td></tr>
        @if($order->discount_amount > 0)<tr><td>Diskon</td><td class="right">- Rp {{ number_format($order->discount_amount, 0, ',', '.') }}</td></tr>@endif
        <tr><td class="bold">TOTAL</td><td class="right bold">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td></tr>
    </table>
    <div class="hr"></div>
    <div class="meta">Estimasi selesai:<br><span class="bold">{{ $order->estimated_completion_at?->format('d-m-Y H:i') ?? '-' }}</span></div>
    @if($order->notes)<div class="hr"></div><div class="meta">Catatan: {{ $order->notes }}</div>@endif
    <div class="hr"></div>
    <div class="center" style="font-size: 10px; margin-top: 4px">Simpan nota ini sebagai bukti pengambilan.<br>Terima kasih.</div>
</body>
</html>
