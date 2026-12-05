@csrf
<div class="space-y-4">
    <div><label class="block text-sm font-medium">Nama</label><input name="name" required maxlength="100" value="{{ old('name', $category->name ?? '') }}" class="mt-1 w-full rounded border-gray-300">@error('name')<p class="text-sm text-red-600">{{ $message }}</p>@enderror</div>
    <div><label class="block text-sm font-medium">Deskripsi</label><textarea name="description" rows="3" class="mt-1 w-full rounded border-gray-300">{{ old('description', $category->description ?? '') }}</textarea></div>
    <div><label class="block text-sm font-medium">Urutan</label><input type="number" name="sort_order" min="0" max="65535" value="{{ old('sort_order', $category->sort_order ?? 0) }}" class="mt-1 w-full rounded border-gray-300"></div>
    <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active ?? true))>Aktif</label>
    <button class="rounded bg-blue-600 px-4 py-2 text-white">Simpan</button>
</div>
