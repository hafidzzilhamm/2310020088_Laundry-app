@extends('layouts.app')
@section('title', 'Edit Metode Pembayaran')
@section('content')<div class="mx-auto max-w-2xl rounded-lg bg-white p-6 shadow"><h1 class="mb-5 text-2xl font-bold">Edit Metode Pembayaran</h1><form method="POST" action="{{ route('payment-methods.update', $method) }}">@method('PUT') @include('payment-methods._form')</form></div>@endsection
