<x-kriyadesa-layout title="Checkout Gabungan — KriyaDesa">
    <h1 class="text-2xl font-bold text-[#26211D] mb-1">Checkout Gabungan Multi-Lapak</h1>
    <p class="text-sm text-[#6E655F] mb-6">Semua paket dikirim dari titik asal tunggal <strong>Gudang BUMDes</strong> dengan proteksi peti kayu.</p>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6"
         x-data="{
            selectedAddressId: '{{ $defaultAddress?->id ?? '' }}',
            couriers: {
                @if ($preview)
                    @foreach ($preview['store_groups'] as $storeId => $group)
                        '{{ $storeId }}': '{{ $group['selected_shipping']['code'] }}',
                    @endforeach
                @endif
            },
            stores: {{ $preview ? collect($preview['store_groups'])->map(fn($g, $id) => [
                'store_id' => $id,
                'store_name' => $g['store']->name,
                'subtotal_product' => $g['subtotal_product'],
                'wooden_crate_cost' => $g['wooden_crate_cost'],
                'billed_weight_kg' => $g['billed_weight_kg'],
                'total_chargeable_gram' => $g['total_chargeable_gram'],
                'shipping_options' => $g['shipping_options'],
                'selected_shipping' => $g['selected_shipping'],
            ])->values()->toJson() : '[]' }},
            totalProduct: {{ $preview['total_product_amount'] ?? 0 }},
            totalShipping: {{ $preview['total_shipping_amount'] ?? 0 }},
            totalPacking: {{ $preview['total_packing_amount'] ?? 0 }},
            grandTotal: {{ $preview['grand_total'] ?? 0 }},
            loading: false,
            showAddressForm: {{ $addresses->isEmpty() ? 'true' : 'false' }},
            async recalc() {
                if (!this.selectedAddressId) return;
                this.loading = true;
                try {
                    const res = await fetch('{{ route('checkout.preview') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({
                            address_id: this.selectedAddressId,
                            couriers: this.couriers,
                        })
                    });
                    if (res.ok) {
                        const data = await res.json();
                        this.stores = data.stores;
                        this.totalProduct = data.total_product_amount;
                        this.totalShipping = data.total_shipping_amount;
                        this.totalPacking = data.total_packing_amount;
                        this.grandTotal = data.grand_total;
                    }
                } finally {
                    this.loading = false;
                }
            },
            formatRp(val) {
                return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(val));
            }
         }">
        <!-- Left Column -->
        <div class="lg:col-span-8 space-y-6">
            <!-- Address Selection -->
            <section class="bg-white border border-[#E8DFD5] rounded-2xl p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="font-bold text-base text-[#26211D]">1. Alamat Pengiriman</h2>
                    <button type="button" @click="showAddressForm = !showAddressForm" class="text-xs font-semibold text-[#B85032] hover:underline">
                        + Tambah Alamat Baru
                    </button>
                </div>

                @if ($addresses->isNotEmpty())
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach ($addresses as $addr)
                            <label class="p-3.5 rounded-xl border cursor-pointer transition"
                                   :class="selectedAddressId == '{{ $addr->id }}' ? 'border-[#B85032] bg-[#FAF7F2]' : 'border-[#E8DFD5]'">
                                <div class="flex items-start gap-2.5">
                                    <input type="radio" x-model="selectedAddressId" value="{{ $addr->id }}" @change="recalc()"
                                           class="mt-1 text-[#B85032] focus:ring-[#B85032]">
                                    <div class="text-xs space-y-0.5">
                                        <p class="font-bold text-[#26211D]">{{ $addr->recipient_name }} ({{ $addr->phone }})</p>
                                        <p class="text-[#6E655F]">{{ $addr->full_address }}</p>
                                        <p class="font-semibold text-[#26211D]">{{ $addr->city_name }} • {{ $addr->postal_code }}</p>
                                    </div>
                                </div>
                            </label>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-[#B45309] bg-[#FEF3C7] px-4 py-2.5 rounded-xl">
                        Anda belum memiliki alamat pengiriman. Silakan isi form alamat baru di bawah ini.
                    </p>
                @endif

                <!-- Add Address Form -->
                <form x-show="showAddressForm" x-cloak method="POST" action="{{ route('checkout.addresses.store') }}" class="pt-4 border-t border-[#E8DFD5] grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium mb-1">Nama Penerima</label>
                        <input type="text" name="recipient_name" value="{{ old('recipient_name', auth()->user()->name) }}" required class="w-full rounded-xl border-[#E8DFD5] text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Nomor HP</label>
                        <input type="text" name="phone" value="{{ old('phone', auth()->user()->phone) }}" required class="w-full rounded-xl border-[#E8DFD5] text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Kota Tujuan</label>
                        <select name="city_id" required class="w-full rounded-xl border-[#E8DFD5] text-sm">
                            <option value="">-- Pilih Kota --</option>
                            @foreach ($cities as $city)
                                <option value="{{ $city['id'] }}">{{ $city['name'] }} ({{ $city['province'] }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Kode Pos</label>
                        <input type="text" name="postal_code" required placeholder="60111" class="w-full rounded-xl border-[#E8DFD5] text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium mb-1">Alamat Lengkap</label>
                        <textarea name="full_address" rows="2" required placeholder="Nama jalan, nomor rumah, RT/RW, kecamatan..." class="w-full rounded-xl border-[#E8DFD5] text-sm"></textarea>
                    </div>
                    <div class="sm:col-span-2 flex justify-end">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-[#26211D] text-white text-xs font-semibold">
                            Simpan Alamat
                        </button>
                    </div>
                </form>
            </section>

            <!-- Store Sub-Orders & Shipping Selection -->
            @if ($preview)
                <section class="space-y-4">
                    <h2 class="font-bold text-base text-[#26211D]">2. Rincian Paket & Kurir Per Lapak</h2>

                    <template x-for="st in stores" :key="st.store_id">
                        <div class="bg-white border border-[#E8DFD5] rounded-2xl p-5 space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[#E8DFD5]">
                                <div>
                                    <h3 class="font-bold text-sm text-[#26211D]" x-text="st.store_name"></h3>
                                    <p class="text-xs text-[#6E655F]">Asal Pengiriman: Gudang BUMDes</p>
                                </div>
                                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-[#FAF7F2] border border-[#E8DFD5]">
                                    Berat Tertagih: <strong x-text="st.billed_weight_kg"></strong> kg (<span x-text="new Intl.NumberFormat('id-ID').format(st.total_chargeable_gram)"></span> g)
                                </span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                                <div class="p-3 rounded-xl bg-[#FAF7F2] border border-[#E8DFD5] space-y-1">
                                    <div class="flex justify-between">
                                        <span class="text-[#6E655F]">Subtotal Produk</span>
                                        <strong x-text="formatRp(st.subtotal_product)"></strong>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-[#6E655F]">Biaya Peti Kayu</span>
                                        <strong class="text-[#B45309]" x-text="formatRp(st.wooden_crate_cost)"></strong>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-[#26211D] mb-1">Pilih Layanan Ekspedisi</label>
                                    <select x-model="couriers[st.store_id]" @change="recalc()" class="w-full rounded-xl border-[#E8DFD5] focus:border-[#B85032] focus:ring-[#B85032] text-xs">
                                        <template x-for="opt in st.shipping_options" :key="opt.code">
                                            <option :value="opt.code" x-text="opt.courier + ' ' + opt.service + ' (' + opt.etd + ') — ' + formatRp(opt.cost)"></option>
                                        </template>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </template>
                </section>
            @endif
        </div>

        <!-- Right Summary & Submit -->
        <div class="lg:col-span-4">
            <div class="bg-white border border-[#E8DFD5] rounded-2xl p-5 sticky top-20 space-y-4">
                <h2 class="font-bold text-base text-[#26211D]">Ringkasan Pembayaran</h2>

                <div class="space-y-2 text-sm">
                    <div class="flex justify-between text-[#6E655F]">
                        <span>Total Harga Gerabah</span>
                        <span class="font-semibold text-[#26211D]" x-text="formatRp(totalProduct)"></span>
                    </div>
                    <div class="flex justify-between text-[#6E655F]">
                        <span>Total Peti Kayu</span>
                        <span class="font-semibold text-[#B45309]" x-text="formatRp(totalPacking)"></span>
                    </div>
                    <div class="flex justify-between text-[#6E655F]">
                        <span>Total Ongkos Kirim</span>
                        <span class="font-semibold text-[#26211D]" x-text="formatRp(totalShipping)"></span>
                    </div>
                </div>

                <div class="pt-3 border-t border-[#E8DFD5] flex justify-between items-baseline">
                    <span class="font-bold text-sm">Grand Total</span>
                    <span class="text-2xl font-extrabold text-[#B85032]" x-text="formatRp(grandTotal)"></span>
                </div>

                <form method="POST" action="{{ route('checkout.process') }}" class="space-y-3">
                    @csrf
                    <input type="hidden" name="address_id" :value="selectedAddressId">
                    <template x-for="(code, storeId) in couriers" :key="storeId">
                        <input type="hidden" :name="'couriers[' + storeId + ']'" :value="code">
                    </template>

                    <button type="submit" :disabled="!selectedAddressId || loading"
                        class="w-full py-3 px-4 rounded-xl bg-[#B85032] hover:bg-[#963D24] disabled:opacity-50 text-white font-semibold text-sm transition">
                        <span x-show="!loading">Bayar dengan Direct QRIS</span>
                        <span x-show="loading">Menghitung Ongkir...</span>
                    </button>
                </form>

                <p class="text-[11px] text-[#6E655F] text-center">
                    Pembayaran diproses otomatis via Duitku QRIS ke rekening penampungan BUMDes.
                </p>
            </div>
        </div>
    </div>
</x-kriyadesa-layout>
