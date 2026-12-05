@extends('layouts.app')
@section('title', 'Tambah Pelanggan')
@section('content')<div class="mx-auto max-w-3xl rounded-lg bg-white p-6 shadow"><h1 class="mb-5 text-2xl font-bold">Tambah Pelanggan</h1><form method="POST" action="{{ route('customers.store') }}">@include('customers._form')</form></div>@endsection
