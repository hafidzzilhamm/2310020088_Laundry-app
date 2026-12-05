@extends('layouts.app')
@section('title', 'Tambah Kategori')
@section('content')<div class="mx-auto max-w-2xl rounded-lg bg-white p-6 shadow"><h1 class="mb-5 text-2xl font-bold">Tambah Kategori Layanan</h1><form method="POST" action="{{ route('service-categories.store') }}">@include('service-categories._form')</form></div>@endsection
