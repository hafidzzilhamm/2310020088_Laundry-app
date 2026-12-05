@csrf
<div class="space-y-4">
    <div><label class="block text-sm font-medium">Kode</label><input name="code" required maxlength="30" value="{{ old('code', $method->code ?? '') }}" class="mt-1 w-full rounded border-gray-300">@error('code')<p class="text-sm text-red-600">{{ $message }}</p>@enderror</div>
    <div><label class="block text-sm font-medium">Nama</label><input name="name" required maxlength="80" value="{{ old('name', $method->name ?? '') }}" class="mt-1 w-full rounded border-gray-300"></div>
    <div><label class="block text-sm font-medium">Jenis</label><select name="type" class="mt-1 w-full rounded border-gray-300">@foreach(\App\Models\PaymentMethod::TYPES as $type)<option value="{{ $type }}" @selected(old('type', $method->type ?? 'cash') === $type)>{{ ucfirst($type) }}</option>@endforeach</select></div>
    <div><label class="block text-sm font-medium">Urutan</label><input type="number" name="sort_order" min="0" value="{{ old('sort_order', $method->sort_order ?? 0) }}" class="mt-1 w-full rounded border-gray-300"></div>
    <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $method->is_active ?? true))>Aktif</label><button class="rounded bg-blue-600 px-4 py-2 text-white">Simpan</button>
</div>
