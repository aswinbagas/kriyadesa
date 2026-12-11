<x-kriyadesa-layout title="KriyaDesa — Sentra Gerabah BUMDes">
    <!-- Homepage Carousel: profile desa is intentionally the first message visitors see. -->
    @php
        $featuredProduct = $featuredProducts->first();
        $featuredImage = $featuredProduct?->primary_image_url;
    @endphp
    <section id="profil-desa" class="scroll-mt-32 mb-8" x-data="{ active: 0, slide: 1, paused: false, total: 4, transitioning: true, moving: false, init() { setInterval(() => { if (!this.paused) this.next() }, 5500) }, next() { if (this.moving) return; this.moving = true; this.transitioning = true; this.slide++ }, previous() { if (this.moving) return; this.moving = true; this.transitioning = true; this.slide-- }, goTo(index) { if (this.moving || this.active === index) return; this.moving = true; this.transitioning = true; this.slide = index + 1; this.active = index }, finishSlide() { if (this.slide === this.total + 1) { this.transitioning = false; this.slide = 1 } else if (this.slide === 0) { this.transitioning = false; this.slide = this.total } this.active = this.slide - 1; this.moving = false } }" @mouseenter="paused = true" @mouseleave="paused = false">
        <div class="relative min-h-[360px] sm:min-h-[390px] rounded-3xl overflow-hidden shadow-sm" role="region" aria-roledescription="carousel" aria-label="Informasi unggulan KriyaDesa">
            <div class="flex min-h-[360px] sm:min-h-[390px] ease-in-out motion-reduce:transition-none" :class="transitioning ? 'transition-transform duration-700' : ''" :style="`transform: translateX(-${slide * 100}%);`" @transitionend="finishSlide()">
            <!-- Clone of the final slide, used for a seamless previous transition -->
            <article class="relative w-full shrink-0 overflow-hidden bg-[#B85032] text-white" aria-hidden="true">
                <div class="absolute -right-14 bottom-[-80px] w-80 h-80 rounded-full bg-[#F4C5A9]/25"></div>
                <div class="absolute right-14 top-10 grid grid-cols-3 gap-3 opacity-30"><span class="w-14 h-20 rounded-b-3xl rounded-t-lg border-4 border-white"></span><span class="w-14 h-14 mt-8 rounded-full border-4 border-white"></span><span class="w-14 h-24 rounded-t-[2rem] border-4 border-white"></span></div>
                <div class="relative h-full min-h-[360px] sm:min-h-[390px] max-w-3xl flex flex-col justify-center px-6 sm:px-10 lg:px-14 py-12">
                    <span class="inline-flex w-fit rounded-full bg-white/15 border border-white/20 px-3 py-1 text-xs font-bold text-[#FCE9D9]">Untuk Usaha &amp; Acara</span>
                    <h2 class="mt-4 max-w-xl text-3xl sm:text-4xl lg:text-5xl font-extrabold leading-tight">Pesan lebih banyak, harga makin bersahabat.</h2>
                    <p class="mt-3 max-w-lg text-sm sm:text-base leading-relaxed text-[#FCE9D9]">Nikmati harga grosir bertingkat untuk suvenir, restoran, kafe, dan kebutuhan dekorasi usaha.</p>
                </div>
            </article>
            <!-- 1. Village profile -->
            <article class="relative w-full shrink-0 overflow-hidden bg-[#352E2A] text-white">
                <div class="absolute inset-y-0 right-0 w-full sm:w-[52%] opacity-35 sm:opacity-100">
                    @if ($featuredImage)
                        <img src="{{ asset($featuredImage) }}" alt="{{ $featuredProduct->name }}" class="w-full h-full object-cover">
                    @else
                        <div class="w-full h-full bg-[radial-gradient(circle_at_70%_30%,#D16B4B,transparent_28%),linear-gradient(135deg,#5D2414,#352E2A)]"></div>
                    @endif
                    <div class="absolute inset-0 bg-gradient-to-r from-[#352E2A] via-[#352E2A]/45 to-transparent"></div>
                </div>
                <div class="relative h-full min-h-[360px] sm:min-h-[390px] max-w-3xl flex flex-col justify-center px-6 sm:px-10 lg:px-14 py-12">
                    <span class="inline-flex w-fit items-center gap-2 rounded-full bg-white/15 border border-white/20 px-3 py-1 text-xs font-semibold text-[#FCE9D9]">Sentra Gerabah Desa</span>
                    <h1 class="mt-4 max-w-xl text-3xl sm:text-4xl lg:text-5xl font-extrabold leading-tight">Dari desa, untuk ruang yang lebih bermakna.</h1>
                    <p class="mt-3 max-w-lg text-sm sm:text-base leading-relaxed text-[#F4DDD0]">KriyaDesa menyatukan karya pengrajin lokal dalam satu ekosistem BUMDes—agar tradisi gerabah terus hidup dan menjangkau lebih banyak rumah.</p>
                    @if ($featuredProduct)
                        <a href="{{ route('store.show', $featuredProduct->store->slug) }}" class="mt-6 inline-flex w-fit items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-[#352E2A] hover:bg-[#FCE9D9] transition">Kenali Pengrajin Kami <span aria-hidden="true">→</span></a>
                    @endif
                </div>
            </article>

            <!-- 2. Product-focused image banner -->
            <article class="relative w-full shrink-0 overflow-hidden bg-[#F0DED0]">
                <div class="absolute inset-y-0 right-0 w-full sm:w-[55%]">
                    @if ($featuredImage)
                        <img src="{{ asset($featuredImage) }}" alt="Koleksi gerabah {{ $featuredProduct->name }}" class="w-full h-full object-cover">
                    @else
                        <div class="w-full h-full bg-[radial-gradient(circle_at_50%_45%,#E8A278,transparent_20%),linear-gradient(135deg,#F7E9DB,#C15A39)]"></div>
                    @endif
                    <div class="absolute inset-0 bg-gradient-to-r from-[#F0DED0] via-[#F0DED0]/80 to-[#F0DED0]/10"></div>
                </div>
                <div class="relative h-full min-h-[360px] sm:min-h-[390px] max-w-3xl flex flex-col justify-center px-6 sm:px-10 lg:px-14 py-12">
                    <span class="inline-flex w-fit rounded-full bg-[#B85032]/10 px-3 py-1 text-xs font-bold text-[#963D24]">Koleksi Pilihan Pengrajin</span>
                    <h2 class="mt-4 max-w-xl text-3xl sm:text-4xl lg:text-5xl font-extrabold leading-tight text-[#26211D]">Gerabah autentik untuk setiap sudut ruang.</h2>
                    <p class="mt-3 max-w-lg text-sm sm:text-base leading-relaxed text-[#5F5149]">Temukan guci, pot, kendi, peralatan dapur, hingga suvenir yang dibuat dengan tangan dan cerita dari desa.</p>
                    <a href="{{ route('home') }}" class="mt-6 inline-flex w-fit items-center gap-2 rounded-xl bg-[#B85032] px-4 py-2.5 text-sm font-bold text-white hover:bg-[#963D24] transition">Belanja Sekarang <span aria-hidden="true">→</span></a>
                </div>
            </article>

            <!-- 3. Graphic assurance banner -->
            <article class="relative w-full shrink-0 overflow-hidden bg-[#285C45] text-white">
                <div class="absolute -right-14 -top-24 w-80 h-80 rounded-full border-[42px] border-[#F6C86E]/20"></div>
                <div class="absolute right-8 bottom-4 text-[150px] leading-none opacity-15" aria-hidden="true">✓</div>
                <div class="relative h-full min-h-[360px] sm:min-h-[390px] max-w-3xl flex flex-col justify-center px-6 sm:px-10 lg:px-14 py-12">
                    <span class="inline-flex w-fit rounded-full bg-[#F6C86E]/20 border border-[#F6C86E]/30 px-3 py-1 text-xs font-bold text-[#FFF0C6]">Jaminan BUMDes</span>
                    <h2 class="mt-4 max-w-xl text-3xl sm:text-4xl lg:text-5xl font-extrabold leading-tight">Dari gudang QC, sampai utuh di tujuan.</h2>
                    <p class="mt-3 max-w-lg text-sm sm:text-base leading-relaxed text-[#D7E8DE]">Pesanan diperiksa secara fisik, didokumentasikan, dan dipacking aman dengan peti kayu sebelum dikirim.</p>
                    <div class="mt-6 flex flex-wrap gap-2 text-xs font-semibold text-[#FFF0C6]"><span class="rounded-lg bg-white/10 px-3 py-2">✓ QC fisik</span><span class="rounded-lg bg-white/10 px-3 py-2">✓ Bukti foto</span><span class="rounded-lg bg-white/10 px-3 py-2">✓ Packing kayu</span></div>
                </div>
            </article>

            <!-- 4. Graphic wholesale banner -->
            <article class="relative w-full shrink-0 overflow-hidden bg-[#B85032] text-white">
                <div class="absolute -right-14 bottom-[-80px] w-80 h-80 rounded-full bg-[#F4C5A9]/25"></div>
                <div class="absolute right-14 top-10 grid grid-cols-3 gap-3 opacity-30" aria-hidden="true"><span class="w-14 h-20 rounded-b-3xl rounded-t-lg border-4 border-white"></span><span class="w-14 h-14 mt-8 rounded-full border-4 border-white"></span><span class="w-14 h-24 rounded-t-[2rem] border-4 border-white"></span></div>
                <div class="relative h-full min-h-[360px] sm:min-h-[390px] max-w-3xl flex flex-col justify-center px-6 sm:px-10 lg:px-14 py-12">
                    <span class="inline-flex w-fit rounded-full bg-white/15 border border-white/20 px-3 py-1 text-xs font-bold text-[#FCE9D9]">Untuk Usaha &amp; Acara</span>
                    <h2 class="mt-4 max-w-xl text-3xl sm:text-4xl lg:text-5xl font-extrabold leading-tight">Pesan lebih banyak, harga makin bersahabat.</h2>
                    <p class="mt-3 max-w-lg text-sm sm:text-base leading-relaxed text-[#FCE9D9]">Nikmati harga grosir bertingkat untuk suvenir, restoran, kafe, dan kebutuhan dekorasi usaha.</p>
                    <a href="{{ route('home') }}" class="mt-6 inline-flex w-fit items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-[#963D24] hover:bg-[#FCE9D9] transition">Lihat Produk Grosir <span aria-hidden="true">→</span></a>
                </div>
            </article>
            <!-- Clone of the first slide, used for a seamless next transition -->
            <article class="relative w-full shrink-0 overflow-hidden bg-[#352E2A] text-white" aria-hidden="true">
                <div class="absolute inset-y-0 right-0 w-full sm:w-[52%] opacity-35 sm:opacity-100">
                    @if ($featuredImage)
                        <img src="{{ asset($featuredImage) }}" alt="" class="w-full h-full object-cover">
                    @else
                        <div class="w-full h-full bg-[radial-gradient(circle_at_70%_30%,#D16B4B,transparent_28%),linear-gradient(135deg,#5D2414,#352E2A)]"></div>
                    @endif
                    <div class="absolute inset-0 bg-gradient-to-r from-[#352E2A] via-[#352E2A]/45 to-transparent"></div>
                </div>
                <div class="relative h-full min-h-[360px] sm:min-h-[390px] max-w-3xl flex flex-col justify-center px-6 sm:px-10 lg:px-14 py-12">
                    <span class="inline-flex w-fit items-center gap-2 rounded-full bg-white/15 border border-white/20 px-3 py-1 text-xs font-semibold text-[#FCE9D9]">Sentra Gerabah Desa</span>
                    <h2 class="mt-4 max-w-xl text-3xl sm:text-4xl lg:text-5xl font-extrabold leading-tight">Dari desa, untuk ruang yang lebih bermakna.</h2>
                    <p class="mt-3 max-w-lg text-sm sm:text-base leading-relaxed text-[#F4DDD0]">KriyaDesa menyatukan karya pengrajin lokal dalam satu ekosistem BUMDes—agar tradisi gerabah terus hidup dan menjangkau lebih banyak rumah.</p>
                </div>
            </article>
            </div>

            <button type="button" @click="previous()" class="absolute left-3 sm:left-5 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-white/90 text-[#26211D] shadow-sm hover:bg-white" aria-label="Banner sebelumnya">‹</button>
            <button type="button" @click="next()" class="absolute right-3 sm:right-5 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-white/90 text-[#26211D] shadow-sm hover:bg-white" aria-label="Banner berikutnya">›</button>
            <div class="absolute bottom-5 left-1/2 -translate-x-1/2 flex gap-2" role="tablist" aria-label="Pilih banner">
                <template x-for="index in total" :key="index"><button type="button" @click="goTo(index - 1)" class="h-2.5 rounded-full transition-all" :class="active === index - 1 ? 'w-7 bg-white' : 'w-2.5 bg-white/55 hover:bg-white/80'" :aria-label="`Tampilkan banner ${index}`"></button></template>
            </div>
        </div>
    </section>

    <!-- Product Grid -->
    <section id="katalog" class="scroll-mt-32">
    @if ($products->isEmpty())
        <div class="bg-white border border-[#E8DFD5] rounded-2xl p-12 text-center">
            <p class="text-lg font-bold text-[#26211D]">Produk gerabah tidak ditemukan</p>
            <p class="text-sm text-[#6E655F] mt-1">Coba ubah kata kunci atau reset filter pencarian Anda.</p>
            <a href="{{ route('home') }}" class="inline-block mt-4 px-5 py-2.5 rounded-xl bg-[#B85032] text-white text-sm font-semibold">Lihat Semua Produk</a>
        </div>
    @else
        <div class="grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-4">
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

                    <div class="p-3 sm:p-4 flex-1 flex flex-col justify-between gap-3">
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
                                <p class="text-base sm:text-lg font-extrabold text-[#B85032]">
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
    </section>
</x-kriyadesa-layout>
