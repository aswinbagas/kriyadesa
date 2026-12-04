<x-kriyadesa-layout :title="$product->name . ' — KriyaDesa'">
    @php
        $tiersJson = $product->wholesaleTiers->map(fn($t) => [
            'min_qty' => (int) $t->min_qty,
            'max_qty' => $t->max_qty ? (int) $t->max_qty : null,
            'unit_price' => (float) $t->unit_price,
        ])->values();
    @endphp

    <nav class="text-xs text-[#6E655F] mb-4 flex items-center gap-2">
        <a href="{{ route('home') }}" class="hover:text-[#B85032]">Beranda</a>
        <span>/</span>
        <a href="{{ route('home', ['category' => $product->category->slug]) }}" class="hover:text-[#B85032]">{{ $product->category->name }}</a>
        <span>/</span>
        <span class="text-[#26211D] font-medium truncate">{{ $product->name }}</span>
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8"
         x-data="{
            activeImg: '{{ $product->primary_image_url ? asset($product->primary_image_url) : '' }}',
            qty: 1,
            basePrice: {{ (float) $product->price }},
            tiers: {{ $tiersJson->toJson() }},
            requiresCrate: {{ $product->requires_wooden_crate ? 'true' : 'false' }},
            useCrate: true,
            maxPerCrate: {{ max(1, (int) $product->max_items_per_crate) }},
            crateFee: {{ (float) $product->wooden_crate_fee }},
            get effectiveUnitPrice() {
                let q = Math.max(1, parseInt(this.qty) || 1);
                let sorted = [...this.tiers].sort((a, b) => b.min_qty - a.min_qty);
                let matched = sorted.find(t => q >= t.min_qty && (t.max_qty === null || q <= t.max_qty));
                return matched ? matched.unit_price : this.basePrice;
            },
            get crateCount() {
                if (!this.requiresCrate && !this.useCrate) return 0;
                let q = Math.max(1, parseInt(this.qty) || 1);
                return Math.ceil(q / this.maxPerCrate);
            },
            get crateCost() {
                return this.crateCount * this.crateFee;
            },
            get productSubtotal() {
                let q = Math.max(1, parseInt(this.qty) || 1);
                return this.effectiveUnitPrice * q;
            },
            formatRp(val) {
                return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(val));
            }
         }">
        <!-- Gallery -->
        <div class="lg:col-span-5 space-y-3">
            <div class="aspect-square rounded-3xl bg-white border border-[#E8DFD5] overflow-hidden flex items-center justify-center">
                <template x-if="activeImg">
                    <img :src="activeImg" alt="{{ $product->name }}" class="w-full h-full object-cover">
                </template>
                <template x-if="!activeImg">
                    <span class="text-sm text-[#6E655F]">Tidak ada foto</span>
                </template>
            </div>

            @if ($product->images->count() > 1)
                <div class="flex gap-2.5 overflow-x-auto">
                    @foreach ($product->images as $img)
                        <button type="button" @click="activeImg = '{{ asset($img->image_url) }}'"
                            class="w-16 h-16 rounded-xl border-2 overflow-hidden shrink-0"
                            :class="activeImg === '{{ asset($img->image_url) }}' ? 'border-[#B85032]' : 'border-[#E8DFD5]'">
                            <img src="{{ asset($img->image_url) }}" alt="" class="w-full h-full object-cover">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Product Info & Add to Cart -->
        <div class="lg:col-span-7 space-y-5">
            <div class="bg-white border border-[#E8DFD5] rounded-3xl p-6 space-y-4">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-3 py-1 rounded-full text-xs font-semibold {{ $product->availability_type === 'ready_stock' ? 'bg-[#EBF5EE] text-[#2E6F40]' : 'bg-[#FEF3C7] text-[#B45309]' }}">
                        {{ $product->availability_type === 'ready_stock' ? 'Ready Stock (' . $product->stock . ' tersisa)' : 'Pre-Order (' . $product->preorder_days . ' hari kerja)' }}
                    </span>
                    @if ($product->requires_wooden_crate)
                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-[#FEF3C7] text-[#B45309]">
                            Wajib Packing Kayu
                        </span>
                    @endif
                    @if ($product->finishing_type)
                        <span class="px-3 py-1 rounded-full text-xs font-medium bg-[#FAF7F2] border border-[#E8DFD5] text-[#6E655F]">
                            Finishing: {{ $product->finishing_type }}
                        </span>
                    @endif
                </div>

                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-[#26211D]">{{ $product->name }}</h1>
                    <div class="flex items-center gap-3 mt-1.5 text-xs text-[#6E655F]">
                        <span>Kategori: <strong class="text-[#26211D]">{{ $product->category->name }}</strong></span>
                        <span>•</span>
                        <a href="{{ route('store.show', $product->store->slug) }}" class="text-[#B85032] font-semibold hover:underline">
                            {{ $product->store->name }}
                        </a>
                        @if ($product->reviews_count > 0)
                            <span>•</span>
                            <span class="text-[#B45309] font-semibold">★ {{ number_format((float) $product->reviews_avg_rating, 1) }} ({{ $product->reviews_count }} ulasan)</span>
                        @endif
                    </div>
                </div>

                <div class="p-4 rounded-2xl bg-[#FAF7F2] border border-[#E8DFD5] flex flex-wrap items-baseline justify-between gap-2">
                    <div>
                        <p class="text-xs text-[#6E655F]">Harga Satuan (Sesuai Jumlah)</p>
                        <p class="text-3xl font-extrabold text-[#B85032]" x-text="formatRp(effectiveUnitPrice)"></p>
                    </div>
                    <div class="text-right text-xs text-[#6E655F]">
                        <p>Dimensi: <strong class="text-[#26211D]">{{ $product->length_cm }} × {{ $product->width_cm }} × {{ $product->height_cm }} cm</strong></p>
                        <p>Berat Bersih: <strong class="text-[#26211D]">{{ number_format($product->weight_gram) }} gram</strong></p>
                    </div>
                </div>

                @if ($product->wholesaleTiers->isNotEmpty())
                    <div>
                        <p class="text-xs font-bold text-[#26211D] uppercase tracking-wider mb-2">Tabel Harga Grosir Bertingkat</p>
                        <div class="overflow-hidden rounded-xl border border-[#E8DFD5]">
                            <table class="w-full text-xs text-left">
                                <thead class="bg-[#FAF7F2] text-[#6E655F]">
                                    <tr>
                                        <th class="px-3 py-2">Jumlah Beli</th>
                                        <th class="px-3 py-2">Harga Satuan</th>
                                        <th class="px-3 py-2">Hemat</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#E8DFD5]">
                                    @foreach ($product->wholesaleTiers as $tier)
                                        <tr>
                                            <td class="px-3 py-2 font-medium">
                                                {{ $tier->min_qty }} {{ $tier->max_qty ? '– ' . $tier->max_qty : '+' }} pcs
                                            </td>
                                            <td class="px-3 py-2 font-bold text-[#B85032]">
                                                Rp {{ number_format((float) $tier->unit_price, 0, ',', '.') }}
                                            </td>
                                            <td class="px-3 py-2 text-[#2E6F40] font-semibold">
                                                {{ round((($product->price - $tier->unit_price) / $product->price) * 100) }}%
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                <div class="p-4 rounded-2xl bg-[#FEF3C7]/60 border border-[#B45309]/25 text-xs space-y-1">
                    <p class="font-bold text-[#B45309]">Info Packing Peti Kayu Gudang BUMDes</p>
                    <p class="text-[#26211D]">
                        Kapasitas: <strong>maks. {{ $product->max_items_per_crate }} unit / peti</strong> • Biaya peti: <strong>Rp {{ number_format((float) $product->wooden_crate_fee, 0, ',', '.') }} / peti</strong> • Tambahan berat kayu: <strong>1.500 gram / peti</strong>.
                    </p>
                </div>

                <form method="POST" action="{{ route('cart.store') }}" class="space-y-4 pt-2 border-t border-[#E8DFD5]">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-[#26211D] mb-1">Jumlah Pembelian</label>
                            <input type="number" name="quantity" x-model.number="qty" min="1"
                                max="{{ $product->availability_type === 'ready_stock' ? max(1, $product->stock) : 500 }}"
                                class="w-full rounded-xl border-[#E8DFD5] focus:border-[#B85032] focus:ring-[#B85032] text-sm">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-[#26211D] mb-1">Packing Peti Kayu</label>
                            @if ($product->requires_wooden_crate)
                                <input type="hidden" name="use_wooden_crate" value="1">
                                <div class="px-3 py-2 rounded-xl bg-[#FAF7F2] border border-[#E8DFD5] text-xs font-semibold text-[#B45309]">
                                    Otomatis Aktif (<span x-text="crateCount"></span> peti = <span x-text="formatRp(crateCost)"></span>)
                                </div>
                            @else
                                <label class="flex items-center gap-2 px-3 py-2 rounded-xl border border-[#E8DFD5] text-xs cursor-pointer">
                                    <input type="checkbox" name="use_wooden_crate" value="1" x-model="useCrate" class="rounded text-[#B85032] focus:ring-[#B85032]">
                                    <span>Pakai Peti Kayu (<span x-text="crateCount"></span> peti = <span x-text="formatRp(crateCost)"></span>)</span>
                                </label>
                            @endif
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[#26211D] mb-1">Catatan untuk Pengrajin (Opsional)</label>
                        <input type="text" name="buyer_note" placeholder="Contoh: minta warna bakaran agak gelap / ukir nama..."
                            class="w-full rounded-xl border-[#E8DFD5] focus:border-[#B85032] focus:ring-[#B85032] text-sm">
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2">
                        <div class="text-xs text-[#6E655F]">
                            Estimasi Subtotal Produk + Peti:
                            <p class="text-lg font-extrabold text-[#26211D]" x-text="formatRp(productSubtotal + crateCost)"></p>
                        </div>

                        <button type="submit"
                            @if($product->availability_type === 'ready_stock' && $product->stock < 1) disabled @endif
                            class="px-6 py-3 rounded-xl bg-[#B85032] hover:bg-[#963D24] disabled:opacity-50 text-white font-semibold text-sm transition">
                            {{ $product->availability_type === 'ready_stock' && $product->stock < 1 ? 'Stok Habis' : '+ Masukkan Keranjang' }}
                        </button>
                    </div>
                </form>
            </div>

            <!-- Description & Store Card -->
            <div class="bg-white border border-[#E8DFD5] rounded-3xl p-6 space-y-4">
                <h2 class="font-bold text-base text-[#26211D]">Deskripsi Kerajinan</h2>
                <p class="text-sm text-[#6E655F] whitespace-pre-line leading-relaxed">{{ $product->description }}</p>

                <div class="pt-4 border-t border-[#E8DFD5] flex items-center justify-between gap-4">
                    <div>
                        <p class="text-xs text-[#6E655F]">Lapak Pengrajin</p>
                        <a href="{{ route('store.show', $product->store->slug) }}" class="font-bold text-sm text-[#26211D] hover:text-[#B85032]">
                            {{ $product->store->name }}
                        </a>
                        <p class="text-xs text-[#6E655F]">{{ $product->store->hamlet_address }}</p>
                    </div>
                    <a href="{{ route('store.show', $product->store->slug) }}" class="px-4 py-2 rounded-xl border border-[#E8DFD5] text-xs font-semibold hover:bg-[#FAF7F2]">
                        Kunjungi Lapak
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Reviews Section -->
    <section class="mt-10 bg-white border border-[#E8DFD5] rounded-3xl p-6">
        <h2 class="text-lg font-bold text-[#26211D] mb-4">Ulasan Pembeli ({{ $product->reviews_count }})</h2>
        @if ($product->reviews->isEmpty())
            <p class="text-sm text-[#6E655F]">Belum ada ulasan untuk produk ini.</p>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach ($product->reviews as $review)
                    <div class="p-4 rounded-2xl bg-[#FAF7F2] border border-[#E8DFD5] space-y-2">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-bold text-[#26211D]">{{ $review->buyer->name }}</span>
                            <span class="text-[#B45309] font-bold">★ {{ $review->rating }}/5</span>
                        </div>
                        @if ($review->comment)
                            <p class="text-sm text-[#26211D]">{{ $review->comment }}</p>
                        @endif
                        @if ($review->photo_url)
                            <img src="{{ asset($review->photo_url) }}" alt="Foto Ulasan" class="w-24 h-24 rounded-xl object-cover border border-[#E8DFD5]">
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</x-kriyadesa-layout>
