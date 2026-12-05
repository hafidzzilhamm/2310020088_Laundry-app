@extends('layouts.app')
@section('title', 'Tambah Metode Pembayaran')
@section('content')<div class="mx-auto max-w-2xl rounded-lg bg-white p-6 shadow"><h1 class="mb-5 text-2xl font-bold">Tambah Metode Pembayaran</h1><form method="POST" action="{{ route('payment-methods.store') }}">@include('payment-methods._form')</form></div>@endsection
