<x-kriyadesa-layout :title="$store->name . ' — KriyaDesa'">
    <div class="bg-white border border-[#E8DFD5] rounded-3xl p-6 mb-8">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-start gap-4">
                <div class="w-16 h-16 rounded-2xl bg-[#FAF7F2] border border-[#E8DFD5] overflow-hidden shrink-0 flex items-center justify-center font-bold text-xl text-[#B85032]">
                    @if ($store->logo_url)
                        <img src="{{ asset($store->logo_url) }}" alt="{{ $store->name }}" class="w-full h-full object-cover">
                    @else
                        {{ strtoupper(substr($store->name, 0, 2)) }}
                    @endif
                </div>
                <div>
                    <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#EBF5EE] text-[#2E6F40] mb-1">
                        Mitra Pengrajin Terverifikasi BUMDes
                    </span>
                    <h1 class="text-2xl font-bold text-[#26211D]">{{ $store->name }}</h1>
                    <p class="text-xs text-[#6E655F] mt-0.5">{{ $store->hamlet_address }} • Pengrajin: {{ $store->owner->name }}</p>
                    @if ($store->craftsman_bio)
                        <p class="text-sm text-[#6E655F] mt-2 max-w-2xl">{{ $store->craftsman_bio }}</p>
                    @endif
                </div>
            </div>

            <div class="bg-[#FAF7F2] border border-[#E8DFD5] rounded-2xl px-5 py-3 text-center shrink-0">
                <p class="text-xs text-[#6E655F]">Rating Lapak</p>
                <p class="text-2xl font-extrabold text-[#B85032]">
                    {{ $reviewCount > 0 ? number_format((float) $avgRating, 1) : 'Baru' }}
                </p>
                <p class="text-[11px] text-[#6E655F]">{{ $reviewCount }} ulasan pembeli</p>
            </div>
        </div>
    </div>

    <h2 class="text-lg font-bold text-[#26211D] mb-4">Katalog Gerabah {{ $store->name }}</h2>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-10">
        @forelse ($products as $product)
            <article class="bg-white border border-[#E8DFD5] rounded-2xl overflow-hidden flex flex-col">
                <a href="{{ route('product.show', $product->slug) }}" class="block aspect-square bg-[#FAF7F2] relative overflow-hidden">
                    @if ($product->primary_image_url)
                        <img src="{{ asset($product->primary_image_url) }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                    @endif
                    <span class="absolute top-2.5 left-2.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $product->availability_type === 'ready_stock' ? 'bg-[#EBF5EE] text-[#2E6F40]' : 'bg-[#FEF3C7] text-[#B45309]' }}">
                        {{ $product->availability_type === 'ready_stock' ? 'Ready Stock' : 'Pre-Order ' . $product->preorder_days . 'h' }}
                    </span>
                </a>
                <div class="p-4 flex-1 flex flex-col justify-between">
                    <div>
                        <p class="text-[11px] text-[#6E655F]">{{ $product->category->name }}</p>
                        <a href="{{ route('product.show', $product->slug) }}" class="font-bold text-sm text-[#26211D] hover:text-[#B85032]">
                            {{ $product->name }}
                        </a>
                    </div>
                    <div class="mt-3">
                        <p class="text-base font-extrabold text-[#B85032]">Rp {{ number_format((float) $product->price, 0, ',', '.') }}</p>
                        <a href="{{ route('product.show', $product->slug) }}" class="mt-2 block w-full text-center py-2 rounded-xl bg-[#B85032] hover:bg-[#963D24] text-white text-xs font-semibold">
                            Lihat Detail
                        </a>
                    </div>
                </div>
            </article>
        @empty
            <div class="col-span-full bg-white border border-[#E8DFD5] rounded-2xl p-8 text-center text-sm text-[#6E655F]">
                Belum ada produk aktif di lapak ini.
            </div>
        @endforelse
    </div>

    <div class="mb-10">
        {{ $products->links() }}
    </div>

    @if ($reviews->isNotEmpty())
        <section class="bg-white border border-[#E8DFD5] rounded-2xl p-6">
            <h3 class="text-base font-bold text-[#26211D] mb-4">Ulasan Pembeli Terbaru</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach ($reviews as $review)
                    <div class="p-4 rounded-xl bg-[#FAF7F2] border border-[#E8DFD5]">
                        <div class="flex items-center justify-between text-xs mb-1">
                            <span class="font-bold text-[#26211D]">{{ $review->buyer->name }}</span>
                            <span class="text-[#B45309] font-semibold">★ {{ $review->rating }}/5</span>
                        </div>
                        <p class="text-[11px] text-[#6E655F] mb-2">Produk: {{ $review->product->name }}</p>
                        @if ($review->comment)
                            <p class="text-sm text-[#26211D]">{{ $review->comment }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</x-kriyadesa-layout>
