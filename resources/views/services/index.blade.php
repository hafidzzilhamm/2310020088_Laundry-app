@extends('layouts.app')
@section('title', 'Layanan')
@section('content')
<div class="max-w-6xl mx-auto space-y-4">
    <div class="flex items-center justify-between"><h1 class="text-2xl font-bold">Layanan</h1><a href="{{ route('services.create') }}" class="rounded bg-blue-600 px-4 py-2 text-white">+ Layanan</a></div>
    <form method="GET" class="flex flex-wrap gap-2 rounded bg-white p-3 shadow"><input name="q" value="{{ request('q') }}" placeholder="Cari nama atau kode" class="rounded border-gray-300"><select name="category_id" class="rounded border-gray-300"><option value="">Semua kategori</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>@endforeach</select><button class="rounded bg-slate-700 px-4 py-2 text-white">Filter</button></form>
    <div class="overflow-x-auto rounded-lg bg-white shadow"><table class="min-w-full text-sm"><thead class="bg-gray-50"><tr><th class="p-3 text-left">Kode / Nama</th><th class="p-3 text-left">Kategori</th><th class="p-3 text-left">Satuan</th><th class="p-3 text-right">Harga Dasar</th><th class="p-3 text-center">Status</th><th class="p-3 text-right">Aksi</th></tr></thead><tbody>
    @forelse($services as $service)<tr class="border-t"><td class="p-3"><span class="font-mono text-xs">{{ $service->code }}</span><div class="font-medium">{{ $service->name }}</div></td><td class="p-3">{{ $service->category->name }}</td><td class="p-3">{{ $service->unit }}</td><td class="p-3 text-right">Rp {{ number_format($service->base_price, 0, ',', '.') }}</td><td class="p-3 text-center">{{ $service->is_active ? 'Aktif' : 'Nonaktif' }}</td><td class="p-3 text-right"><a class="text-blue-700" href="{{ route('services.edit', $service) }}">Edit</a><form class="ml-3 inline" method="POST" action="{{ route('services.destroy', $service) }}" onsubmit="return confirm('Hapus layanan ini?')">@csrf @method('DELETE')<button class="text-red-700">Hapus</button></form></td></tr>
    @empty<tr><td colspan="6" class="p-6 text-center text-gray-500">Belum ada layanan.</td></tr>@endforelse
    </tbody></table></div><div>{{ $services->links() }}</div>
</div>
@endsection
