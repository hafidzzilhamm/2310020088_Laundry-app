@extends('layouts.app')

@section('title', 'Laporan')

@section('content')
    <div class="max-w-5xl mx-auto space-y-4">
        <h1 class="text-xl font-bold">Laporan</h1>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <a href="{{ route('reports.sales') }}" class="bg-white rounded shadow p-4 hover:bg-gray-50">
                <div class="font-semibold">Penjualan per Periode</div>
                <div class="text-xs text-gray-500">Omzet akrual harian dalam rentang tanggal.</div>
            </a>
            <a href="{{ route('reports.by-service') }}" class="bg-white rounded shadow p-4 hover:bg-gray-50">
                <div class="font-semibold">Penjualan per Layanan</div>
                <div class="text-xs text-gray-500">Jumlah layanan dan omzet per kategori.</div>
            </a>
            <a href="{{ route('reports.by-payment-method') }}" class="bg-white rounded shadow p-4 hover:bg-gray-50">
                <div class="font-semibold">Penerimaan per Metode Bayar</div>
                <div class="text-xs text-gray-500">Kas masuk dari pembayaran sukses.</div>
            </a>
            @if(auth()->user()->isOwner())
                <a href="{{ route('reports.by-branch') }}" class="bg-white rounded shadow p-4 hover:bg-gray-50">
                    <div class="font-semibold">Penjualan per Cabang</div>
                    <div class="text-xs text-gray-500">Ringkasan omzet konsolidasi semua cabang.</div>
                </a>
            @endif
            <a href="{{ route('reports.receivables') }}" class="bg-white rounded shadow p-4 hover:bg-gray-50">
                <div class="font-semibold">Piutang</div>
                <div class="text-xs text-gray-500">Order aktif yang masih memiliki sisa tagihan.</div>
            </a>
        </div>
    </div>
@endsection
