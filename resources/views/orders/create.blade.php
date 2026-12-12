@extends('layouts.app')

@section('title', 'Buat Order Baru')

@section('content')
    <div class="max-w-5xl mx-auto bg-white p-6 rounded shadow" x-data="orderForm(@js($services))">
        <h1 class="text-xl font-bold">Buat Order Baru</h1>
        <p class="text-sm text-gray-600 mb-4">Cabang aktif: <strong>{{ $activeBranch?->name }}</strong></p>

        <form method="POST" action="{{ route('orders.store') }}" class="space-y-6">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="space-y-1">
                    <label for="customer_id" class="block text-sm font-medium">Pelanggan</label>
                    <select id="customer_id" name="customer_id" required class="w-full border-gray-300 rounded">
                        <option value="">-- pilih pelanggan --</option>
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>
                                {{ $customer->name }} — {{ $customer->phone }}
                            </option>
                        @endforeach
                    </select>
                    @error('customer_id') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                </div>
                <div class="space-y-1">
                    <label for="estimated_completion_at" class="block text-sm font-medium">Estimasi selesai</label>
                    <input id="estimated_completion_at" type="datetime-local" name="estimated_completion_at"
                           value="{{ old('estimated_completion_at', $defaultEstimate) }}" class="w-full border-gray-300 rounded">
                    @error('estimated_completion_at') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                </div>
                <div class="md:col-span-2 space-y-1">
                    <label for="notes" class="block text-sm font-medium">Catatan order</label>
                    <textarea id="notes" name="notes" rows="2" maxlength="1000" class="w-full border-gray-300 rounded">{{ old('notes') }}</textarea>
                    @error('notes') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="space-y-3">
                <h2 class="font-semibold">Item layanan</h2>
                <div class="overflow-x-auto border rounded">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-3 py-2 text-left">Layanan</th>
                                <th class="px-3 py-2 text-right">Qty</th>
                                <th class="px-3 py-2 text-left">Catatan item</th>
                                <th class="px-3 py-2 text-right">Harga</th>
                                <th class="px-3 py-2 text-right">Subtotal</th>
                                <th class="w-12"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(item, index) in items" :key="item.uid">
                                <tr class="border-t align-top">
                                    <td class="p-2 min-w-64">
                                        <select x-model.number="item.service_id" @change="updateLine(item)" class="w-full border-gray-300 rounded">
                                            <option value="">-- pilih layanan --</option>
                                            <template x-for="service in services" :key="service.id">
                                                <option :value="service.id" x-text="`${service.name} (${service.unit}) — ${formatRupiah(service.price)}/${service.unit}`"></option>
                                            </template>
                                        </select>
                                        <p class="text-xs text-gray-500 mt-1" x-show="selectedService(item)" x-text="minInfo(selectedService(item))"></p>
                                        <p class="text-xs text-red-600 mt-1" x-show="errors[index]" x-text="errors[index]"></p>
                                    </td>
                                    <td class="p-2 w-28">
                                        <input type="number" min="0.001" step="0.001" x-model.number="item.quantity" @input="updateLine(item)" class="w-full border-gray-300 rounded text-right">
                                        <p class="text-xs text-gray-500 text-right" x-text="selectedService(item)?.unit ?? ''"></p>
                                    </td>
                                    <td class="p-2 min-w-40">
                                        <input type="text" x-model="item.item_notes" maxlength="500" class="w-full border-gray-300 rounded" placeholder="Opsional">
                                    </td>
                                    <td class="p-2 text-right whitespace-nowrap" x-text="formatRupiah(item.unit_price)"></td>
                                    <td class="p-2 text-right font-medium whitespace-nowrap" x-text="formatRupiah(item.subtotal)"></td>
                                    <td class="p-2 text-center">
                                        <button type="button" @click="removeItem(index)" :disabled="items.length === 1" class="text-red-600 disabled:text-gray-300">Hapus</button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                <div class="flex flex-wrap justify-between items-center gap-4">
                    <button type="button" @click="addItem()" class="px-3 py-2 border rounded hover:bg-gray-50">+ Tambah item</button>
                    <div class="text-right">
                        <div class="text-sm text-gray-500">Perkiraan total</div>
                        <div class="text-2xl font-bold" x-text="formatRupiah(grandTotal)"></div>
                    </div>
                </div>
                <template x-for="(item, index) in items" :key="`hidden-${item.uid}`">
                    <div>
                        <input type="hidden" :name="`items[${index}][service_id]`" :value="item.service_id">
                        <input type="hidden" :name="`items[${index}][quantity]`" :value="item.quantity">
                        <input type="hidden" :name="`items[${index}][item_notes]`" :value="item.item_notes">
                    </div>
                </template>
                @error('items') <p class="text-red-600 text-sm">{{ $message }}</p> @enderror
                @if($errors->has('items.*')) <p class="text-red-600 text-sm">Periksa pilihan layanan dan jumlah setiap item.</p> @endif
            </div>

            <div class="flex gap-2">
                <button class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">Simpan order</button>
                <a href="{{ route('orders.index') }}" class="px-4 py-2 rounded border">Batal</a>
            </div>
        </form>
    </div>

    <script>
        function orderForm(services) {
            return {
                services,
                nextUid: 2,
                errors: {},
                items: [{ uid: 1, service_id: '', quantity: 1, item_notes: '', unit_price: 0, subtotal: 0 }],
                get grandTotal() {
                    return this.items.reduce((sum, item) => sum + (Number(item.subtotal) || 0), 0);
                },
                selectedService(item) {
                    return this.services.find((service) => Number(service.id) === Number(item.service_id)) ?? null;
                },
                trimNumber(value) {
                    return String(value).replace(/\.?0+$/, '');
                },
                minInfo(service) {
                    return `Minimal ${this.trimNumber(service.minimum_quantity)} ${service.unit} · kelipatan ${this.trimNumber(service.quantity_step)}`;
                },
                addItem() {
                    this.items.push({ uid: this.nextUid++, service_id: '', quantity: 1, item_notes: '', unit_price: 0, subtotal: 0 });
                },
                removeItem(index) {
                    if (this.items.length > 1) this.items.splice(index, 1);
                },
                updateLine(item) {
                    const service = this.selectedService(item);
                    item.unit_price = service ? Number(service.price) || 0 : 0;
                    item.subtotal = Math.round(item.unit_price * (Number(item.quantity) || 0));
                },
                formatRupiah(value) {
                    return `Rp ${(Number(value) || 0).toLocaleString('id-ID')}`;
                },
            };
        }
    </script>
@endsection
