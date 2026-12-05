@csrf
<div class="grid gap-4 md:grid-cols-2">
    <div><label class="block text-sm font-medium">Nama</label><input name="name" required maxlength="150" value="{{ old('name', $customer->name ?? '') }}" class="mt-1 w-full rounded border-gray-300"></div>
    <div><label class="block text-sm font-medium">Telepon</label><input name="phone" required maxlength="30" value="{{ old('phone', $customer->phone ?? '') }}" class="mt-1 w-full rounded border-gray-300">@error('phone')<p class="text-sm text-red-600">{{ $message }}</p>@enderror</div>
    <div><label class="block text-sm font-medium">Email</label><input type="email" name="email" maxlength="150" value="{{ old('email', $customer->email ?? '') }}" class="mt-1 w-full rounded border-gray-300"></div>
    <div><label class="block text-sm font-medium">Tipe</label><select name="type" class="mt-1 w-full rounded border-gray-300">@foreach(\App\Models\Customer::TYPES as $type)<option value="{{ $type }}" @selected(old('type', $customer->type ?? 'umum') === $type)>{{ ucfirst($type) }}</option>@endforeach</select></div>
    <div class="md:col-span-2"><label class="block text-sm font-medium">Alamat</label><textarea name="address" rows="2" class="mt-1 w-full rounded border-gray-300">{{ old('address', $customer->address ?? '') }}</textarea></div>
    <div class="md:col-span-2"><label class="block text-sm font-medium">Catatan</label><textarea name="notes" rows="2" class="mt-1 w-full rounded border-gray-300">{{ old('notes', $customer->notes ?? '') }}</textarea></div>
    <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $customer->is_active ?? true))>Aktif</label>
</div>
<button class="mt-5 rounded bg-blue-600 px-4 py-2 text-white">Simpan</button>
