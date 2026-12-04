<x-kriyadesa-layout title="KriyaDesa — Sentra Gerabah BUMDes">
    <!-- Hero Section -->
    <section class="bg-white border border-[#E8DFD5] rounded-3xl p-6 sm:p-8 mb-8 overflow-hidden">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
            <div class="lg:col-span-8 space-y-3">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold bg-[#FEF3C7] text-[#B45309]">
                    1 BUMDes • Banyak Lapak • Khusus Gerabah Desa
                </span>
                <h1 class="text-2xl sm:text-4xl font-extrabold text-[#26211D] leading-tight">
                    Gerabah Asli Pengrajin Desa, <span class="text-[#B85032]">Aman Sampai Tujuan</span>
                </h1>
                <p class="text-sm sm:text-base text-[#6E655F] max-w-2xl">
                    Belanja langsung dari sanggar gerabah lokal dalam satu checkout gabungan. Setiap pesanan melalui <strong>Quality Control fisik & packing peti kayu</strong> terpusat di Gudang BUMDes.
                </p>
                <div class="flex flex-wrap items-center gap-2 pt-2">
                    @foreach ($categories as $cat)
                        <a href="{{ route('home', array_merge(request()->except('page'), ['category' => $cat->slug])) }}"
                           class="px-3.5 py-1.5 rounded-full text-xs font-semibold border transition {{ request('category') === $cat->slug ? 'bg-[#B85032] text-white border-[#B85032]' : 'bg-[#FAF7F2] text-[#26211D] border-[#E8DFD5] hover:border-[#B85032]' }}">
                            {{ $cat->name }}
                        </a>
                    @endforeach
                    <a href="#profil-desa"
                       class="px-3.5 py-1.5 rounded-full text-xs font-semibold border border-[#B85032]/30 bg-white text-[#B85032] hover:bg-[#FAF7F2] transition">
                        Tentang Profil Desa &rarr;
                    </a>
                </div>
            </div>
            <div class="lg:col-span-4 bg-[#FAF7F2] border border-[#E8DFD5] rounded-2xl p-4 space-y-2.5 text-xs">
                <p class="font-bold text-sm text-[#26211D]">Jaminan Transaksi BUMDes</p>
                <div class="flex items-start gap-2.5 text-[#6E655F]">
                    <span class="w-5 h-5 rounded-full bg-[#EBF5EE] text-[#2E6F40] flex items-center justify-center font-bold shrink-0">1</span>
                    <span>Dana ditahan aman (<em>escrow</em>) di rekening BUMDes hingga gerabah diterima utuh.</span>
                </div>
                <div class="flex items-start gap-2.5 text-[#6E655F]">
                    <span class="w-5 h-5 rounded-full bg-[#EBF5EE] text-[#2E6F40] flex items-center justify-center font-bold shrink-0">2</span>
                    <span>Foto bukti QC gudang sebelum barang dipeti kayu & dikirim ekspedisi.</span>
                </div>
                <div class="flex items-start gap-2.5 text-[#6E655F]">
                    <span class="w-5 h-5 rounded-full bg-[#EBF5EE] text-[#2E6F40] flex items-center justify-center font-bold shrink-0">3</span>
                    <span>Harga grosir bertingkat otomatis untuk pembelian suvenir & restoran.</span>
                </div>
            </div>
        </div>
    </section>

    <!-- Filter Bar -->
    <section class="bg-white border border-[#E8DFD5] rounded-2xl p-4 mb-6">
        <form method="GET" action="{{ route('home') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <div class="lg:col-span-2">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari guci, pot terakota, kendi, lapak..."
                    class="w-full rounded-xl border-[#E8DFD5] focus:border-[#B85032] focus:ring-[#B85032] text-sm">
            </div>

            <select name="category" class="rounded-xl border-[#E8DFD5] focus:border-[#B85032] focus:ring-[#B85032] text-sm">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->slug }}" {{ request('category') === $cat->slug ? 'selected' : '' }}>
                        {{ $cat->name }}
                    </option>
                @endforeach
            </select>

            <select name="availability" class="rounded-xl border-[#E8DFD5] focus:border-[#B85032] focus:ring-[#B85032] text-sm">
                <option value="">Semua Ketersediaan</option>
                <option value="ready_stock" {{ request('availability') === 'ready_stock' ? 'selected' : '' }}>Ready Stock</option>
                <option value="pre_order" {{ request('availability') === 'pre_order' ? 'selected' : '' }}>Pre-Order</option>
            </select>

            <select name="finishing" class="rounded-xl border-[#E8DFD5] focus:border-[#B85032] focus:ring-[#B85032] text-sm">
                <option value="">Semua Finishing</option>
                @foreach ($finishingTypes as $finish)
                    <option value="{{ $finish }}" {{ request('finishing') === $finish ? 'selected' : '' }}>
                        {{ $finish }}
                    </option>
                @endforeach
            </select>

            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-4 py-2 rounded-xl bg-[#B85032] hover:bg-[#963D24] text-white text-sm font-semibold transition">
                    Terapkan
                </button>
                @if (request()->anyFilled(['q', 'category', 'availability', 'finishing', 'store', 'sort']))
                    <a href="{{ route('home') }}" class="px-3 py-2 rounded-xl border border-[#E8DFD5] text-sm text-[#6E655F] hover:bg-[#FAF7F2]">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </section>

    <!-- Store Pills -->
    <section class="mb-6 flex items-center gap-2 overflow-x-auto pb-1">
        <span class="text-xs font-semibold text-[#6E655F] shrink-0">Lapak Pengrajin:</span>
        @foreach ($stores as $st)
            <a href="{{ route('store.show', $st->slug) }}"
               class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white border border-[#E8DFD5] hover:border-[#B85032] text-xs font-semibold text-[#26211D] transition">
                <span class="w-2 h-2 rounded-full bg-[#B85032]"></span>
                {{ $st->name }}
            </a>
        @endforeach
    </section>

    <!-- Product Grid -->
    @if ($products->isEmpty())
        <div class="bg-white border border-[#E8DFD5] rounded-2xl p-12 text-center">
            <p class="text-lg font-bold text-[#26211D]">Produk gerabah tidak ditemukan</p>
            <p class="text-sm text-[#6E655F] mt-1">Coba ubah kata kunci atau reset filter pencarian Anda.</p>
            <a href="{{ route('home') }}" class="inline-block mt-4 px-5 py-2.5 rounded-xl bg-[#B85032] text-white text-sm font-semibold">Lihat Semua Produk</a>
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            @foreach ($products as $product)
                <article class="bg-white border border-[#E8DFD5] rounded-2xl overflow-hidden flex flex-col hover:shadow-md transition">
                    <a href="{{ route('product.show', $product->slug) }}" class="block relative aspect-square bg-[#FAF7F2] overflow-hidden">
                        @if ($product->primary_image_url)
                            <img src="{{ asset($product->primary_image_url) }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                        @else
                            <div class="w-full h-full flex items-center justify-center text-[#6E655F] text-xs">Foto Gerabah</div>
                        @endif

                        <div class="absolute top-2.5 left-2.5 flex flex-wrap gap-1.5">
                            @if ($product->availability_type === 'ready_stock')
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#EBF5EE] text-[#2E6F40] shadow-sm">
                                    Ready Stock
                                </span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#FEF3C7] text-[#B45309] shadow-sm">
                                    Pre-Order {{ $product->preorder_days }}h
                                </span>
                            @endif
                        </div>

                        @if ($product->requires_wooden_crate)
                            <span class="absolute bottom-2.5 left-2.5 px-2 py-0.5 rounded-lg text-[10px] font-semibold bg-[#FEF3C7]/95 text-[#B45309] border border-[#B45309]/20">
                                Wajib Packing Kayu
                            </span>
                        @endif
                    </a>

                    <div class="p-4 flex-1 flex flex-col justify-between gap-3">
                        <div>
                            <div class="flex items-center justify-between gap-2 text-[11px] text-[#6E655F] mb-1">
                                <a href="{{ route('store.show', $product->store->slug) }}" class="font-medium hover:text-[#B85032] truncate">
                                    {{ $product->store->name }}
                                </a>
                                <span class="shrink-0">{{ $product->category->name }}</span>
                            </div>
                            <a href="{{ route('product.show', $product->slug) }}" class="font-bold text-sm text-[#26211D] hover:text-[#B85032] line-clamp-2">
                                {{ $product->name }}
                            </a>
                            <p class="text-xs text-[#6E655F] mt-1">
                                {{ $product->length_cm }}×{{ $product->width_cm }}×{{ $product->height_cm }} cm • {{ number_format($product->weight_gram) }}g
                                @if ($product->finishing_type)
                                    • {{ $product->finishing_type }}
                                @endif
                            </p>
                        </div>

                        <div>
                            <div class="flex items-baseline justify-between gap-2">
                                <p class="text-lg font-extrabold text-[#B85032]">
                                    Rp {{ number_format((float) $product->price, 0, ',', '.') }}
                                </p>
                                @if ($product->reviews_count > 0)
                                    <span class="text-xs text-[#6E655F]">
                                        ★ {{ number_format((float) $product->reviews_avg_rating, 1) }} ({{ $product->reviews_count }})
                                    </span>
                                @endif
                            </div>

                            @if ($product->wholesaleTiers->isNotEmpty())
                                @php $lowestTier = $product->wholesaleTiers->sortBy('unit_price')->first(); @endphp
                                <p class="text-[11px] text-[#2E6F40] font-medium mt-0.5">
                                    Grosir mulai Rp {{ number_format((float) $lowestTier->unit_price, 0, ',', '.') }} (min. {{ $lowestTier->min_qty }} pcs)
                                </p>
                            @endif

                            <a href="{{ route('product.show', $product->slug) }}"
                               class="mt-3 block w-full text-center py-2 rounded-xl bg-[#B85032] hover:bg-[#963D24] text-white text-xs font-semibold transition">
                                Lihat Detail & Beli
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-8">
            {{ $products->links() }}
        </div>
    @endif

    <!-- Profil Desa & Sentra Pengrajin Section -->
    <section id="profil-desa" class="mt-14 scroll-mt-20 space-y-6">
        <div class="bg-white border border-[#E8DFD5] rounded-3xl p-6 sm:p-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <!-- Narasi Desa -->
                <div class="lg:col-span-7 space-y-4">
                    <div class="flex items-center gap-3">
                        <img src="{{ asset('images/logo-mark.jpeg') }}" alt="Lambang Desa Sentra Gerabah" width="48" height="48" class="w-12 h-12 shrink-0 rounded-2xl object-cover border border-[#E8DFD5]">
                        <div>
                            <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#EBF5EE] text-[#2E6F40]">
                                Profil Desa Sentra Gerabah
                            </span>
                            <h2 class="text-2xl font-extrabold text-[#26211D]">
                                Desa Sentra Gerabah &amp; BUMDes KriyaDesa
                            </h2>
                        </div>
                    </div>

                    <p class="text-sm text-[#6E655F] leading-relaxed">
                        Berakar dari tradisi turun-temurun pengrajin tanah liat di <strong>Dusun Krajan</strong> dan <strong>Dusun Karanganyar</strong>, sentra gerabah desa kami memadukan teknik putar tangan klasik, pembakaran kayu jati tradisional, hingga lapisan glasir <em>food-grade</em> modern yang ramah lingkungan.
                    </p>
                    <p class="text-sm text-[#6E655F] leading-relaxed">
                        Melalui <strong>BUMDes KriyaDesa</strong>, seluruh sanggar pengrajin desa berkolaborasi dalam satu ekosistem pemasaran digital. BUMDes mengelola <strong>Gudang QC &amp; Packing Peti Kayu Terpadu</strong>, pendampingan operasional bagi pengrajin senior, serta rekening penampungan (<em>escrow</em>) yang menjamin keutuhan barang bagi pembeli dan pembayaran adil bagi pengrajin.
                    </p>

                    <!-- Statistik Desa -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-2">
                        <div class="p-3.5 rounded-2xl bg-[#FAF7F2] border border-[#E8DFD5]">
                            <p class="text-xs text-[#6E655F]">Sanggar Aktif</p>
                            <p class="text-2xl font-extrabold text-[#B85032]">{{ $villageStats['active_stores'] }}</p>
                            <p class="text-[11px] text-[#6E655F]">Lapak warga desa</p>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-[#FAF7F2] border border-[#E8DFD5]">
                            <p class="text-xs text-[#6E655F]">Karya Gerabah</p>
                            <p class="text-2xl font-extrabold text-[#26211D]">{{ $villageStats['active_products'] }}</p>
                            <p class="text-[11px] text-[#6E655F]">Produk siap kirim &amp; PO</p>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-[#FAF7F2] border border-[#E8DFD5]">
                            <p class="text-xs text-[#6E655F]">Kategori Kriya</p>
                            <p class="text-2xl font-extrabold text-[#2E6F40]">{{ $villageStats['categories_count'] }}</p>
                            <p class="text-[11px] text-[#6E655F]">Ragam fungsi gerabah</p>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-[#FAF7F2] border border-[#E8DFD5]">
                            <p class="text-xs text-[#6E655F]">Pesanan Selesai</p>
                            <p class="text-2xl font-extrabold text-[#B45309]">{{ $villageStats['completed_orders'] }}</p>
                            <p class="text-[11px] text-[#6E655F]">Terkirim aman peti kayu</p>
                        </div>
                    </div>
                </div>

                <!-- Pilar & Informasi Pusat Desa -->
                <div class="lg:col-span-5 space-y-4">
                    <div class="p-5 rounded-2xl bg-[#FAF7F2] border border-[#E8DFD5] space-y-3">
                        <h3 class="font-bold text-sm text-[#26211D]">Keunggulan Sentra Gerabah Desa</h3>
                        <ul class="space-y-2.5 text-xs text-[#6E655F]">
                            <li class="flex items-start gap-2.5">
                                <span class="w-5 h-5 rounded-full bg-[#B85032]/15 text-[#B85032] font-bold flex items-center justify-center shrink-0">✓</span>
                                <span><strong class="text-[#26211D]">Tanah Liat Alami Pilihan:</strong> Diambil dari sumber lempung lokal berkualitas tinggi, dibakar matang sehingga kuat dan tidak mudah rembes.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span class="w-5 h-5 rounded-full bg-[#B85032]/15 text-[#B85032] font-bold flex items-center justify-center shrink-0">✓</span>
                                <span><strong class="text-[#26211D]">Gudang QC &amp; Peti Kayu BUMDes:</strong> Setiap karya dari berbagai dusun dikumpulkan di gudang desa untuk difoto bukti keutuhan dan dipeti kayu sebelum naik ekspedisi.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span class="w-5 h-5 rounded-full bg-[#B85032]/15 text-[#B85032] font-bold flex items-center justify-center shrink-0">✓</span>
                                <span><strong class="text-[#26211D]">Pendampingan Pengrajin Senior:</strong> Staf BUMDes membantu pengelolaan digital lapak warga agar seluruh generasi pengrajin bisa menjangkau pasar nasional.</span>
                            </li>
                        </ul>
                    </div>

                    <div class="p-5 rounded-2xl bg-[#FEF3C7]/60 border border-[#B45309]/25 space-y-1.5 text-xs">
                        <p class="font-bold text-[#B45309] uppercase tracking-wide">Balai &amp; Gudang Pusat BUMDes</p>
                        <p class="font-semibold text-[#26211D]">Jl. Raya Sentra Gerabah No. 1, Dusun Krajan</p>
                        <p class="text-[#6E655F]">Jam Operasional Gudang &amp; Layanan Pengunjung: Senin – Sabtu, 08.00 – 16.00 WIB</p>
                    </div>
                </div>
            </div>

            <!-- Daftar Sanggar & Dusun Pengrajin -->
            @if ($stores->isNotEmpty())
                <div class="mt-8 pt-6 border-t border-[#E8DFD5]">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                        <div>
                            <h3 class="font-bold text-base text-[#26211D]">Sanggar &amp; Dusun Pengrajin Terverifikasi</h3>
                            <p class="text-xs text-[#6E655F]">Kenali langsung pengrajin lokal yang berkarya di balik setiap gerabah.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach ($stores as $st)
                            <div class="p-4 rounded-2xl bg-[#FAF7F2] border border-[#E8DFD5] flex flex-col justify-between gap-3">
                                <div class="space-y-1.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <h4 class="font-bold text-sm text-[#26211D]">{{ $st->name }}</h4>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-[#EBF5EE] text-[#2E6F40]">
                                            Mitra BUMDes
                                        </span>
                                    </div>
                                    <p class="text-[11px] font-medium text-[#B85032]">{{ $st->hamlet_address }}</p>
                                    @if ($st->craftsman_bio)
                                        <p class="text-xs text-[#6E655F] leading-relaxed">{{ $st->craftsman_bio }}</p>
                                    @endif
                                </div>
                                <div>
                                    <a href="{{ route('store.show', $st->slug) }}" class="inline-flex items-center gap-1 text-xs font-semibold text-[#B85032] hover:underline">
                                        Kunjungi Profil &amp; Katalog {{ $st->name }} &rarr;
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>
</x-kriyadesa-layout>
