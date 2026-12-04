<x-kriyadesa-layout title="Keranjang Belanja — KriyaDesa">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-[#26211D]">Keranjang Belanja</h1>
            <p class="text-sm text-[#6E655F]">Produk dikelompokkan per lapak pengrajin. Semua dikirim terpadu dari Gudang BUMDes.</p>
        </div>
        <a href="{{ route('home') }}" class="text-sm font-semibold text-[#B85032] hover:underline">+ Lanjut Belanja</a>
    </div>

    @if ($groupedStores->isEmpty())
        <div class="bg-white border border-[#E8DFD5] rounded-3xl p-12 text-center">
            <p class="text-lg font-bold text-[#26211D]">Keranjang Anda masih kosong</p>
            <p class="text-sm text-[#6E655F] mt-1">Jelajahi beragam gerabah pilihan dari pengrajin desa kami.</p>
            <a href="{{ route('home') }}" class="inline-block mt-5 px-6 py-2.5 rounded-xl bg-[#B85032] hover:bg-[#963D24] text-white text-sm font-semibold">
                Jelajahi Katalog
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-8 space-y-5">
                @foreach ($groupedStores as $group)
                    <div class="bg-white border border-[#E8DFD5] rounded-2xl overflow-hidden">
                        <div class="px-5 py-3.5 bg-[#FAF7F2] border-b border-[#E8DFD5] flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="font-bold text-sm text-[#26211D]">{{ $group['store']->name }}</p>
                                <p class="text-xs text-[#6E655F]">{{ $group['store']->hamlet_address }}</p>
                            </div>
                            <div class="text-xs text-right">
                                <span class="px-2.5 py-1 rounded-full bg-[#FEF3C7] text-[#B45309] font-semibold">
                                    {{ $group['total_crates'] }} Peti Kayu • Estimasi Berat {{ $group['billed_weight_kg'] }} kg
                                </span>
                            </div>
                        </div>

                        <div class="divide-y divide-[#E8DFD5]">
                            @foreach ($group['items'] as $entry)
                                @php
                                    $item = $entry['cart_item'];
                                    $product = $entry['product'];
                                    $m = $entry['metrics'];
                                @endphp
                                <div class="p-5 flex flex-col sm:flex-row gap-4">
                                    <a href="{{ route('product.show', $product->slug) }}" class="w-20 h-20 rounded-xl bg-[#FAF7F2] border border-[#E8DFD5] overflow-hidden shrink-0">
                                        @if ($product->primary_image_url)
                                            <img src="{{ asset($product->primary_image_url) }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                                        @endif
                                    </a>

                                    <div class="flex-1 min-w-0 space-y-2">
                                        <div class="flex items-start justify-between gap-3">
                                            <div>
                                                <a href="{{ route('product.show', $product->slug) }}" class="font-bold text-sm text-[#26211D] hover:text-[#B85032]">
                                                    {{ $product->name }}
                                                </a>
                                                <p class="text-xs text-[#6E655F]">
                                                    Harga satuan: <strong class="text-[#B85032]">Rp {{ number_format($m['unit_price'], 0, ',', '.') }}</strong>
                                                    @if ($m['unit_price'] < (float) $product->price)
                                                        <span class="ml-1 px-1.5 py-0.5 rounded bg-[#EBF5EE] text-[#2E6F40] text-[10px] font-semibold">Harga Grosir Aktif</span>
                                                    @endif
                                                </p>
                                            </div>

                                            <form method="POST" action="{{ route('cart.destroy', $item) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-xs text-red-600 hover:underline">Hapus</button>
                                            </form>
                                        </div>

                                        <form method="POST" action="{{ route('cart.update', $item) }}" class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center pt-1">
                                            @csrf
                                            @method('PATCH')

                                            <div class="sm:col-span-3">
                                                <label class="block text-[10px] text-[#6E655F]">Qty</label>
                                                <input type="number" name="quantity" value="{{ $item->quantity }}" min="1"
                                                    max="{{ $product->availability_type === 'ready_stock' ? max(1, $product->stock) : 500 }}"
                                                    class="w-full rounded-lg border-[#E8DFD5] text-xs">
                                            </div>

                                            <div class="sm:col-span-4">
                                                <label class="block text-[10px] text-[#6E655F]">Packing Kayu</label>
                                                @if ($product->requires_wooden_crate)
                                                    <input type="hidden" name="use_wooden_crate" value="1">
                                                    <span class="inline-block text-[11px] font-semibold text-[#B45309]">Wajib ({{ $m['crate_count'] }} peti)</span>
                                                @else
                                                    <label class="inline-flex items-center gap-1.5 text-xs">
                                                        <input type="checkbox" name="use_wooden_crate" value="1" {{ $item->use_wooden_crate ? 'checked' : '' }} class="rounded text-[#B85032]">
                                                        <span>Peti ({{ $m['crate_count'] }}x)</span>
                                                    </label>
                                                @endif
                                            </div>

                                            <div class="sm:col-span-3">
                                                <label class="block text-[10px] text-[#6E655F]">Catatan</label>
                                                <input type="text" name="buyer_note" value="{{ $item->buyer_note }}" placeholder="Catatan..."
                                                    class="w-full rounded-lg border-[#E8DFD5] text-xs">
                                            </div>

                                            <div class="sm:col-span-2 text-right">
                                                <button type="submit" class="w-full px-3 py-1.5 rounded-lg border border-[#B85032] text-[#B85032] hover:bg-[#B85032] hover:text-white text-xs font-semibold transition">
                                                    Simpan
                                                </button>
                                            </div>
                                        </form>

                                        <div class="flex flex-wrap items-center justify-between text-xs pt-1 text-[#6E655F]">
                                            <span>
                                                Packing Kayu: <strong>{{ $m['crate_count'] }} peti</strong> (Rp {{ number_format($m['crate_cost'], 0, ',', '.') }}) • Berat tertagih: {{ number_format($m['chargeable_weight_gram']) }}g
                                            </span>
                                            <span class="font-bold text-[#26211D]">
                                                Subtotal: Rp {{ number_format($m['subtotal'], 0, ',', '.') }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Summary -->
            <div class="lg:col-span-4">
                <div class="bg-white border border-[#E8DFD5] rounded-2xl p-5 sticky top-20 space-y-4">
                    <h2 class="font-bold text-base text-[#26211D]">Ringkasan Belanja</h2>

                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between text-[#6E655F]">
                            <span>Total Harga Gerabah</span>
                            <span class="font-semibold text-[#26211D]">Rp {{ number_format($grandProductTotal, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between text-[#6E655F]">
                            <span>Estimasi Biaya Peti Kayu</span>
                            <span class="font-semibold text-[#26211D]">Rp {{ number_format($grandCrateTotal, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between text-xs text-[#6E655F]">
                            <span>Ongkos Kirim</span>
                            <span>Dihitung saat checkout</span>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-[#E8DFD5] flex justify-between items-baseline">
                        <span class="font-bold text-sm text-[#26211D]">Estimasi Awal</span>
                        <span class="text-xl font-extrabold text-[#B85032]">
                            Rp {{ number_format($grandProductTotal + $grandCrateTotal, 0, ',', '.') }}
                        </span>
                    </div>

                    <a href="{{ route('checkout.index') }}" class="block w-full text-center py-3 rounded-xl bg-[#B85032] hover:bg-[#963D24] text-white font-semibold text-sm transition">
                        Lanjut ke Checkout
                    </a>
                </div>
            </div>
        </div>
    @endif
</x-kriyadesa-layout>
