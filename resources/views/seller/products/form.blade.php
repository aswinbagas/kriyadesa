@php
    $isEdit = $product->exists;
    $existingTiers = $isEdit
        ? $product->wholesaleTiers->map(fn($t) => ['min_qty' => $t->min_qty, 'max_qty' => $t->max_qty, 'unit_price' => (int) $t->unit_price])->values()->all()
        : [];
    $existingImages = $isEdit ? $product->images : collect();
    $existingImagesPayload = $existingImages->map(fn($img) => [
        'id' => $img->id,
        'url' => asset($img->image_url),
    ])->values()->all();
@endphp

<x-seller-layout :title="$isEdit ? 'Edit Produk — KriyaDesa' : 'Tambah Produk — KriyaDesa'">
    <div class="bg-white border border-[#E8DFD5] rounded-2xl p-6"
         x-data="productGallery(@js([
            'availability' => old('availability_type', $product->availability_type ?? 'ready_stock'),
            'tiers' => old('tiers', $existingTiers),
            'existingImages' => $existingImagesPayload,
            'oldDeleteIds' => array_values(array_map('intval', old('delete_image_ids', []))),
            'oldGalleryOrder' => array_values(old('gallery_order', [])),
         ]))">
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
            <div class="p-4 rounded-2xl bg-[#FAF7F2] border border-[#E8DFD5] space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="text-xs font-bold uppercase text-[#26211D]">Galeri Foto Produk</p>
                        <p class="text-[11px] text-[#6E655F] mt-0.5">
                            Seret (drag &amp; drop) foto untuk mengatur urutan. Foto paling kiri (urutan #1) otomatis menjadi Foto Utama.
                        </p>
                    </div>
                    <label class="flex items-center gap-2 text-xs font-semibold">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $product->is_active ?? true) ? 'checked' : '' }} class="rounded text-[#B85032]">
                        <span>Tampilkan Produk di Etalase</span>
                    </label>
                </div>

                <!-- Unified Sortable Gallery (Existing + New Photos) -->
                <div x-show="galleryItems.length > 0" x-cloak class="space-y-2">
                    <div x-sort.ghost="reorderBySort($item, $position)"
                         x-sort:config="sortConfig()"
                         class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <template x-for="(item, idx) in galleryItems" :key="item.uid">
                            <div data-gallery-item
                                 x-sort:item="item.uid"
                                 class="cursor-grab active:cursor-grabbing select-none rounded-xl bg-white border p-2 space-y-2 transition-colors"
                                 :class="idx === 0 ? 'border-[#B85032] ring-2 ring-[#B85032]/20' : 'border-[#E8DFD5] hover:border-[#C9B9AA]'">
                                <div class="relative aspect-square rounded-lg overflow-hidden bg-[#FAF7F2]">
                                    <img :src="item.url" :alt="item.name" class="w-full h-full object-cover pointer-events-none">

                                    <span x-show="idx === 0"
                                          class="absolute top-1.5 left-1.5 px-2 py-0.5 rounded-md bg-[#B85032] text-white text-[10px] font-bold shadow-sm">
                                        Utama
                                    </span>
                                    <span x-show="idx > 0"
                                          class="absolute top-1.5 left-1.5 px-2 py-0.5 rounded-md bg-[#26211D]/75 text-white text-[10px] font-bold"
                                          x-text="'#' + (idx + 1)">
                                    </span>

                                    <span x-show="item.type === 'new'"
                                          class="absolute top-1.5 right-1.5 px-1.5 py-0.5 rounded-md bg-[#2E6F40] text-white text-[10px] font-bold shadow-sm">
                                        Baru
                                    </span>
                                </div>

                                <input type="hidden" name="gallery_order[]" :value="galleryOrderToken(item)">

                                <div x-sort:ignore class="flex items-center justify-between gap-1 pt-0.5 text-[11px]">
                                    <div class="flex items-center gap-1">
                                        <button type="button"
                                                @click="moveItem(idx, -1)"
                                                :disabled="idx === 0"
                                                title="Geser ke kiri"
                                                class="px-1.5 py-0.5 rounded border border-[#E8DFD5] text-[#6E655F] hover:text-[#26211D] hover:bg-[#FAF7F2] disabled:opacity-30 disabled:cursor-not-allowed">&larr;</button>
                                        <button type="button"
                                                @click="moveItem(idx, 1)"
                                                :disabled="idx === galleryItems.length - 1"
                                                title="Geser ke kanan"
                                                class="px-1.5 py-0.5 rounded border border-[#E8DFD5] text-[#6E655F] hover:text-[#26211D] hover:bg-[#FAF7F2] disabled:opacity-30 disabled:cursor-not-allowed">&rarr;</button>
                                    </div>

                                    <button type="button"
                                            @click="removeItem(item.uid)"
                                            class="font-semibold text-red-600 hover:text-red-700"
                                            x-text="item.type === 'existing' ? 'Hapus' : 'Batal'"></button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Hidden inputs & recovery strip for deleted existing photos -->
                <div x-show="deletedExistingImages.length > 0" x-cloak class="rounded-xl border border-red-200 bg-red-50/60 p-3 space-y-2">
                    <template x-for="del in deletedExistingImages" :key="'del-' + del.id">
                        <input type="hidden" name="delete_image_ids[]" :value="del.id">
                    </template>
                    <p class="text-xs font-semibold text-red-700">
                        Foto yang akan dihapus saat disimpan (<span x-text="deletedExistingImages.length"></span>):
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <template x-for="del in deletedExistingImages" :key="'del-chip-' + del.id">
                            <div class="flex items-center gap-2 bg-white border border-red-200 rounded-lg p-1.5 pr-2.5">
                                <img :src="del.url" alt="Foto akan dihapus" class="w-8 h-8 rounded object-cover opacity-70">
                                <button type="button"
                                        @click="restoreDeletedImage(del.id)"
                                        class="text-[11px] font-semibold text-[#26211D] hover:text-[#B85032]">
                                    Batalkan
                                </button>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Upload New Photos -->
                <div class="space-y-2">
                    <input type="file" name="images[]" multiple accept="image/*" x-ref="fileInput" class="hidden">

                    <label class="flex flex-col items-center justify-center gap-1 rounded-xl border-2 border-dashed border-[#D7C9BA] bg-white hover:border-[#B85032] hover:bg-[#FAF7F2]/60 px-4 py-5 text-center cursor-pointer transition"
                           @dragover.prevent="$el.classList.add('border-[#B85032]', 'bg-[#FAF7F2]')"
                           @dragleave.prevent="$el.classList.remove('border-[#B85032]', 'bg-[#FAF7F2]')"
                           @drop.prevent="$el.classList.remove('border-[#B85032]', 'bg-[#FAF7F2]'); handleNewImages({ target: { files: $event.dataTransfer.files } })">
                        <span class="text-xs font-semibold text-[#26211D]">
                            + {{ $isEdit ? 'Pilih atau seret foto baru / tambahan ke sini' : 'Pilih atau seret foto produk ke sini' }}
                        </span>
                        <span class="text-[11px] text-[#6E655F]">
                            Bisa pilih lebih dari satu foto (maks. 4MB/foto). Foto baru dapat langsung digeser ke paling kiri sebagai Foto Utama.
                        </span>
                        <input type="file"
                               multiple
                               accept="image/*"
                               @change="handleNewImages($event); $event.target.value = ''"
                               class="hidden">
                    </label>
                </div>
            </div>

            <div class="pt-4 border-t border-[#E8DFD5] flex justify-end">
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#B85032] hover:bg-[#963D24] text-white font-semibold text-sm">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Terbitkan Produk' }}
                </button>
            </div>
        </form>
    </div>
</x-seller-layout>
