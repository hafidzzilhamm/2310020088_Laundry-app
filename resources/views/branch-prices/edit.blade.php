@extends('layouts.app')
@section('title', 'Edit Harga Cabang')
@section('content')<div class="mx-auto max-w-2xl rounded-lg bg-white p-6 shadow"><h1 class="mb-5 text-2xl font-bold">Edit Harga Cabang</h1><form method="POST" action="{{ route('branch-prices.update', $branchPrice) }}">@method('PUT') @include('branch-prices._form')</form></div>@endsection
