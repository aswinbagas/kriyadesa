<x-seller-layout title="Katalog Produk Lapak — KriyaDesa">
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-[#26211D]">Katalog Produk Gerabah</h1>
                <p class="text-sm text-[#6E655F]">Kelola stok, dimensi volumetrik, kapasitas peti kayu, dan harga grosir bertingkat.</p>
            </div>
            <a href="{{ route('seller.products.create') }}" class="px-4 py-2.5 rounded-xl bg-[#B85032] hover:bg-[#963D24] text-white text-xs font-semibold">
                + Tambah Produk
            </a>
        </div>

        <div class="bg-white border border-[#E8DFD5] rounded-2xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-[#FAF7F2] text-[#6E655F]">
                        <tr>
                            <th class="px-4 py-3">Produk</th>
                            <th class="px-4 py-3">Harga & Grosir</th>
                            <th class="px-4 py-3">Stok / Tipe</th>
                            <th class="px-4 py-3">Peti Kayu</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E8DFD5]">
                        @forelse ($products as $product)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <div class="w-12 h-12 rounded-xl bg-[#FAF7F2] border border-[#E8DFD5] overflow-hidden shrink-0">
                                            @if ($product->primary_image_url)
                                                <img src="{{ asset($product->primary_image_url) }}" alt="" class="w-full h-full object-cover">
                                            @endif
                                        </div>
                                        <div>
                                            <p class="font-bold text-sm text-[#26211D]">{{ $product->name }}</p>
                                            <p class="text-[#6E655F]">{{ $product->category->name }} • {{ $product->length_cm }}×{{ $product->width_cm }}×{{ $product->height_cm }} cm ({{ $product->weight_gram }}g)</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-bold text-[#B85032]">Rp {{ number_format((float) $product->price, 0, ',', '.') }}</p>
                                    @if ($product->wholesaleTiers->isNotEmpty())
                                        <p class="text-[#2E6F40]">{{ $product->wholesaleTiers->count() }} tingkat grosir</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if ($product->availability_type === 'ready_stock')
                                        <span class="px-2 py-0.5 rounded-full bg-[#EBF5EE] text-[#2E6F40] font-semibold">Ready ({{ $product->stock }})</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full bg-[#FEF3C7] text-[#B45309] font-semibold">PO {{ $product->preorder_days }}h</span>
                                    @endif
                                    @if (! $product->is_active)
                                        <span class="ml-1 px-2 py-0.5 rounded-full bg-gray-200 text-gray-700">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-[#6E655F]">
                                    {{ $product->requires_wooden_crate ? 'Wajib' : 'Opsional' }} • Maks {{ $product->max_items_per_crate }}/peti
                                    <br>Rp {{ number_format((float) $product->wooden_crate_fee, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                                    <a href="{{ route('seller.products.edit', $product) }}" class="px-3 py-1.5 rounded-lg border border-[#E8DFD5] font-semibold hover:bg-[#FAF7F2]">Edit</a>
                                    <form method="POST" action="{{ route('seller.products.destroy', $product) }}" class="inline" onsubmit="return confirm('Hapus / nonaktifkan produk ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-3 py-1.5 rounded-lg border border-red-200 text-red-700 hover:bg-red-50 font-semibold">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-[#6E655F]">Belum ada produk. Tambahkan produk gerabah pertama Anda!</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{ $products->links() }}
    </div>
</x-seller-layout>
