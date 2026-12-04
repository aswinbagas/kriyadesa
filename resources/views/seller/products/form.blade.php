@php
    $isEdit = $product->exists;
    $existingTiers = $isEdit
        ? $product->wholesaleTiers->map(fn($t) => ['min_qty' => $t->min_qty, 'max_qty' => $t->max_qty, 'unit_price' => (int) $t->unit_price])->values()->all()
        : [];
@endphp

<x-seller-layout :title="$isEdit ? 'Edit Produk — KriyaDesa' : 'Tambah Produk — KriyaDesa'">
    <div class="bg-white border border-[#E8DFD5] rounded-2xl p-6"
         x-data="{
            availability: '{{ old('availability_type', $product->availability_type ?? 'ready_stock') }}',
            tiers: {{ json_encode(old('tiers', $existingTiers)) }},
            addTier() {
                this.tiers.push({ min_qty: '', max_qty: '', unit_price: '' });
            },
            removeTier(idx) {
                this.tiers.splice(idx, 1);
            }
         }">
        <div class="flex items-center justify-between mb-6 pb-4 border-b border-[#E8DFD5]">
            <h1 class="text-xl font-bold text-[#26211D]">{{ $isEdit ? 'Edit Produk Gerabah' : 'Tambah Produk Gerabah Baru' }}</h1>
            <a href="{{ route('seller.products.index') }}" class="text-xs font-semibold text-[#6E655F] hover:text-[#26211D]">&larr; Kembali</a>
        </div>

        <form method="POST" action="{{ $isEdit ? route('seller.products.update', $product) : route('seller.products.store') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold mb-1">Nama Produk Gerabah</label>
                    <input type="text" name="name" value="{{ old('name', $product->name) }}" required class="w-full rounded-xl border-[#E8DFD5] text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold mb-1">Kategori Fungsi</label>
                    <select name="category_id" required class="w-full rounded-xl border-[#E8DFD5] text-sm">
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" {{ old('category_id', $product->category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold mb-1">Jenis Finishing</label>
                    <input type="text" name="finishing_type" value="{{ old('finishing_type', $product->finishing_type) }}" placeholder="Contoh: Terakota Polos, Glasir, Bakar Hitam" class="w-full rounded-xl border-[#E8DFD5] text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold mb-1">Harga Normal Satuan (Rp)</label>
                    <input type="number" name="price" value="{{ old('price', $product->price ? (int) $product->price : '') }}" min="1000" required class="w-full rounded-xl border-[#E8DFD5] text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold mb-1">Tipe Ketersediaan</label>
                    <select name="availability_type" x-model="availability" class="w-full rounded-xl border-[#E8DFD5] text-sm">
                        <option value="ready_stock">Ready Stock</option>
                        <option value="pre_order">Pre-Order</option>
                    </select>
                </div>

                <div x-show="availability === 'ready_stock'">
                    <label class="block text-xs font-semibold mb-1">Jumlah Stok Tersedia</label>
                    <input type="number" name="stock" value="{{ old('stock', $product->stock ?? 10) }}" min="0" class="w-full rounded-xl border-[#E8DFD5] text-sm">
                </div>

                <div x-show="availability === 'pre_order'" x-cloak>
                    <label class="block text-xs font-semibold mb-1">Estimasi Lama Produksi (Hari)</label>
                    <input type="number" name="preorder_days" value="{{ old('preorder_days', $product->preorder_days ?? 7) }}" min="1" max="90" class="w-full rounded-xl border-[#E8DFD5] text-sm">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold mb-1">Deskripsi Produk</label>
                    <textarea name="description" rows="4" required class="w-full rounded-xl border-[#E8DFD5] text-sm">{{ old('description', $product->description) }}</textarea>
                </div>
            </div>

            <!-- Dimensions & Crate -->
            <div class="p-4 rounded-2xl bg-[#FAF7F2] border border-[#E8DFD5] space-y-4">
                <p class="text-xs font-bold uppercase text-[#B45309]">Dimensi Volumetrik & Aturan Packing Peti Kayu</p>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Berat Bersih (gram)</label>
                        <input type="number" name="weight_gram" value="{{ old('weight_gram', $product->weight_gram) }}" min="50" required class="w-full rounded-xl border-[#E8DFD5] text-sm bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Panjang (cm)</label>
                        <input type="number" name="length_cm" value="{{ old('length_cm', $product->length_cm) }}" min="1" required class="w-full rounded-xl border-[#E8DFD5] text-sm bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Lebar (cm)</label>
                        <input type="number" name="width_cm" value="{{ old('width_cm', $product->width_cm) }}" min="1" required class="w-full rounded-xl border-[#E8DFD5] text-sm bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Tinggi (cm)</label>
                        <input type="number" name="height_cm" value="{{ old('height_cm', $product->height_cm) }}" min="1" required class="w-full rounded-xl border-[#E8DFD5] text-sm bg-white">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-center">
                    <label class="flex items-center gap-2 text-xs font-semibold">
                        <input type="checkbox" name="requires_wooden_crate" value="1" {{ old('requires_wooden_crate', $product->requires_wooden_crate) ? 'checked' : '' }} class="rounded text-[#B85032]">
                        <span>Wajib Packing Peti Kayu</span>
                    </label>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Maks. Unit per Peti</label>
                        <input type="number" name="max_items_per_crate" value="{{ old('max_items_per_crate', $product->max_items_per_crate ?? 1) }}" min="1" required class="w-full rounded-xl border-[#E8DFD5] text-sm bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Biaya Peti Kayu (Rp/peti)</label>
                        <input type="number" name="wooden_crate_fee" value="{{ old('wooden_crate_fee', (int) ($product->wooden_crate_fee ?? 25000)) }}" min="0" required class="w-full rounded-xl border-[#E8DFD5] text-sm bg-white">
                    </div>
                </div>
            </div>

            <!-- Wholesale Tiers -->
            <div class="p-4 rounded-2xl bg-[#FAF7F2] border border-[#E8DFD5] space-y-3">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-bold uppercase text-[#26211D]">Harga Grosir Bertingkat (Opsional)</p>
                    <button type="button" @click="addTier()" class="px-3 py-1 rounded-lg bg-[#26211D] text-white text-xs font-semibold">+ Tambah Tingkat</button>
                </div>

                <template x-for="(tier, idx) in tiers" :key="idx">
                    <div class="grid grid-cols-3 sm:grid-cols-4 gap-2 items-center">
                        <input type="number" :name="'tiers['+idx+'][min_qty]'" x-model="tier.min_qty" placeholder="Min Qty" min="2" class="rounded-lg border-[#E8DFD5] text-xs bg-white">
                        <input type="number" :name="'tiers['+idx+'][max_qty]'" x-model="tier.max_qty" placeholder="Max Qty (kosong = ∞)" class="rounded-lg border-[#E8DFD5] text-xs bg-white">
                        <input type="number" :name="'tiers['+idx+'][unit_price]'" x-model="tier.unit_price" placeholder="Harga/unit (Rp)" min="500" class="rounded-lg border-[#E8DFD5] text-xs bg-white">
                        <button type="button" @click="removeTier(idx)" class="text-xs text-red-600 font-semibold text-left">Hapus</button>
                    </div>
                </template>
            </div>

            <!-- Images & Status -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
                <div>
                    <label class="block text-xs font-semibold mb-1">Unggah Foto Produk (bisa pilih lebih dari satu)</label>
                    <input type="file" name="images[]" multiple accept="image/*" class="text-xs">
                </div>
                <label class="flex items-center gap-2 text-xs font-semibold">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $product->is_active ?? true) ? 'checked' : '' }} class="rounded text-[#B85032]">
                    <span>Tampilkan Produk di Etalase</span>
                </label>
            </div>

            <div class="pt-4 border-t border-[#E8DFD5] flex justify-end">
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#B85032] hover:bg-[#963D24] text-white font-semibold text-sm">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Terbitkan Produk' }}
                </button>
            </div>
        </form>
    </div>
</x-seller-layout>
