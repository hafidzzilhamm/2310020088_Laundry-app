@extends('layouts.app')
@section('title', 'Kategori Layanan')
@section('content')
<div class="max-w-6xl mx-auto space-y-4">
    <div class="flex items-center justify-between"><h1 class="text-2xl font-bold">Kategori Layanan</h1><a href="{{ route('service-categories.create') }}" class="rounded bg-blue-600 px-4 py-2 text-white">+ Kategori</a></div>
    <div class="overflow-x-auto rounded-lg bg-white shadow"><table class="min-w-full text-sm"><thead class="bg-gray-50"><tr><th class="p-3 text-left">Nama</th><th class="p-3 text-left">Deskripsi</th><th class="p-3 text-center">Layanan</th><th class="p-3 text-center">Status</th><th class="p-3 text-right">Aksi</th></tr></thead><tbody>
    @forelse($categories as $category)
        <tr class="border-t"><td class="p-3 font-medium">{{ $category->name }}</td><td class="p-3">{{ $category->description }}</td><td class="p-3 text-center">{{ $category->services_count }}</td><td class="p-3 text-center">{{ $category->is_active ? 'Aktif' : 'Nonaktif' }}</td><td class="p-3 text-right"><a class="text-blue-700" href="{{ route('service-categories.edit', $category) }}">Edit</a><form class="ml-3 inline" method="POST" action="{{ route('service-categories.destroy', $category) }}" onsubmit="return confirm('Hapus kategori ini?')">@csrf @method('DELETE')<button class="text-red-700">Hapus</button></form></td></tr>
    @empty<tr><td colspan="5" class="p-6 text-center text-gray-500">Belum ada kategori.</td></tr>@endforelse
    </tbody></table></div><div>{{ $categories->links() }}</div>
</div>
@endsection
