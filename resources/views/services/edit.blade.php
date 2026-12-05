@extends('layouts.app')
@section('title', 'Edit Layanan')
@section('content')<div class="mx-auto max-w-3xl rounded-lg bg-white p-6 shadow"><h1 class="mb-5 text-2xl font-bold">Edit Layanan</h1><form method="POST" action="{{ route('services.update', $service) }}">@method('PUT') @include('services._form')</form></div>@endsection
