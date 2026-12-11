<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'KriyaDesa — Sentra Gerabah BUMDes' }}</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo-mark.jpeg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-[#FAF7F2] text-[#26211D] antialiased">
    @php
        $user = auth()->user();
        $headerCategories = \App\Models\Category::orderBy('name')->get();
        $headerStores = \App\Models\Store::where('status', 'active')->orderBy('name')->get();
        $cartCount = $user ? \App\Models\CartItem::where('user_id', $user->id)->sum('quantity') : 0;
        $hasSellerAccess = $user && (
            $user->role === 'seller' ||
            (in_array($user->role, ['admin_bumdes', 'warehouse_staff'], true) && $user->storeOperators()->exists())
        );
    @endphp

    <!-- Marketplace Header -->
    <header class="sticky top-0 z-40 bg-white border-b border-[#E8DFD5]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center h-[68px] gap-3 sm:gap-5">
                <!-- Brand -->
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 shrink-0">
                    <img src="{{ asset('images/logo-mark.jpeg') }}" alt="Logo KriyaDesa" width="40" height="40" class="w-10 h-10 shrink-0 rounded-xl object-cover border border-[#E8DFD5] shadow-sm">
                    <div class="leading-tight hidden sm:block">
                        <span class="block font-bold text-lg tracking-tight text-[#26211D]">KriyaDesa</span>
                        <span class="block text-[11px] text-[#6E655F] font-medium">Sentra Gerabah BUMDes</span>
                    </div>
                </a>

                <!-- Primary discovery action -->
                <form method="GET" action="{{ route('home') }}#katalog" class="flex flex-1 min-w-0">
                    @foreach (request()->except(['page', 'q']) as $key => $value)
                        @if (is_scalar($value))
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @endif
                    @endforeach
                    <label for="header-search" class="sr-only">Cari produk KriyaDesa</label>
                    <div class="relative flex-1 min-w-0">
                        <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 sm:w-5 sm:h-5 text-[#9A8F87]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m21 21-4.35-4.35m1.35-5.65a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z" />
                        </svg>
                        <input id="header-search" type="search" name="q" value="{{ request('q') }}" placeholder="Cari guci, pot terakota, kendi, atau lapak pengrajin"
                            class="w-full h-10 sm:h-11 pl-9 sm:pl-11 pr-3 sm:pr-4 rounded-xl border-[#E8DFD5] bg-[#FAF7F2] text-xs sm:text-sm placeholder:text-[#9A8F87] focus:border-[#B85032] focus:bg-white focus:ring-[#B85032]" aria-label="Cari produk KriyaDesa">
                    </div>
                </form>

                <!-- Right Actions -->
                <div class="ml-auto flex shrink-0 items-center gap-2 sm:gap-3">
                    <a href="{{ route('cart.index') }}" aria-label="Keranjang" title="Keranjang" class="relative inline-flex items-center justify-center w-10 h-10 shrink-0 rounded-xl border border-[#E8DFD5] bg-[#FAF7F2] hover:bg-[#F3ECE2] text-[#26211D] transition">
                        <svg class="w-5 h-5 text-[#B85032]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                        @if ($cartCount > 0)
                            <span class="absolute -top-1.5 -right-1.5 min-w-[18px] h-[18px] px-1 inline-flex items-center justify-center text-[10px] font-bold rounded-full bg-[#B85032] text-white border-2 border-white">
                                {{ $cartCount }}
                            </span>
                        @endif
                    </a>

                    @auth
                        @php
                            $avatarSrc = $user->avatar_url
                                ? (\Illuminate\Support\Str::startsWith($user->avatar_url, ['http://', 'https://']) ? $user->avatar_url : asset($user->avatar_url))
                                : null;
                        @endphp
                        <div class="relative" x-data="{ open: false }">
                            <button @click="open = !open" type="button" aria-label="Menu Profil" title="{{ $user->name }}" class="inline-flex items-center justify-center w-10 h-10 rounded-full border border-[#E8DFD5] bg-white hover:ring-2 hover:ring-[#B85032]/30 overflow-hidden transition focus:outline-none focus:ring-2 focus:ring-[#B85032]/40">
                                @if ($avatarSrc)
                                    <img src="{{ $avatarSrc }}" alt="{{ $user->name }}" class="w-full h-full object-cover">
                                @else
                                    <span class="w-full h-full bg-[#B85032]/15 text-[#B85032] flex items-center justify-center text-sm font-bold">
                                        {{ strtoupper(substr($user->name, 0, 1)) }}
                                    </span>
                                @endif
                            </button>

                            <div x-show="open" @click.away="open = false" x-cloak class="absolute right-0 mt-2 w-56 rounded-xl bg-white border border-[#E8DFD5] shadow-lg py-1.5 z-50">
                                <div class="px-4 py-2 border-b border-[#E8DFD5]">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="text-xs font-semibold text-[#26211D] truncate">{{ $user->name }}</p>
                                        <span class="shrink-0 text-[10px] px-1.5 py-0.5 rounded bg-[#FAF7F2] border border-[#E8DFD5] text-[#6E655F] uppercase">
                                            {{ str_replace('_', ' ', $user->role) }}
                                        </span>
                                    </div>
                                    <p class="text-[11px] text-[#6E655F] truncate mt-0.5">{{ $user->email }}</p>
                                </div>
                                <a href="{{ route('buyer.orders.index') }}" class="block px-4 py-2 text-sm text-[#26211D] hover:bg-[#FAF7F2]">Pesanan Saya</a>
                                @if ($hasSellerAccess)
                                    <a href="{{ route('seller.dashboard') }}" class="block px-4 py-2 text-sm text-[#26211D] hover:bg-[#FAF7F2]">Seller Center</a>
                                @endif
                                @if (in_array($user->role, ['warehouse_staff', 'admin_bumdes'], true))
                                    <a href="{{ route('warehouse.qc.index') }}" class="block px-4 py-2 text-sm text-[#26211D] hover:bg-[#FAF7F2]">Panel Gudang & QC</a>
                                @endif
                                @if ($user->role === 'admin_bumdes')
                                    <a href="{{ route('admin.payouts.index') }}" class="block px-4 py-2 text-sm text-[#26211D] hover:bg-[#FAF7F2]">Admin BUMDes</a>
                                @endif
                                <a href="{{ route('profile.edit') }}" class="block px-4 py-2 text-sm text-[#26211D] hover:bg-[#FAF7F2]">Profil Akun</a>
                                <form method="POST" action="{{ route('logout') }}" class="border-t border-[#E8DFD5] mt-1 pt-1">
                                    @csrf
                                    <button type="submit" class="w-full text-left px-4 py-2 text-sm text-red-700 hover:bg-red-50">Keluar</button>
                                </form>
                            </div>
                        </div>
                    @else
                        <a href="{{ route('login') }}" class="hidden sm:inline-flex px-3.5 py-2 rounded-xl text-sm font-medium text-[#26211D] hover:bg-[#FAF7F2]">Masuk</a>
                        <a href="{{ route('register') }}" class="hidden sm:inline-flex px-4 py-2 rounded-xl bg-[#B85032] hover:bg-[#963D24] text-white text-sm font-semibold transition">Daftar</a>
                        <div class="relative sm:hidden" x-data="{ open: false }">
                            <button @click="open = !open" type="button" aria-label="Menu akun" class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-[#E8DFD5] bg-[#B85032]/10 text-[#B85032] transition hover:ring-2 hover:ring-[#B85032]/30">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.75 6.75a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.5 20.118a7.5 7.5 0 0 1 15 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.5-1.632Z" /></svg>
                            </button>
                            <div x-show="open" @click.away="open = false" x-cloak class="absolute right-0 z-50 mt-2 w-40 overflow-hidden rounded-xl border border-[#E8DFD5] bg-white py-1.5 shadow-lg">
                                <a href="{{ route('login') }}" class="block px-4 py-2 text-sm font-medium text-[#26211D] hover:bg-[#FAF7F2]">Masuk</a>
                                <a href="{{ route('register') }}" class="block px-4 py-2 text-sm font-medium text-[#B85032] hover:bg-[#FAF7F2]">Daftar</a>
                            </div>
                        </div>
                    @endauth
                </div>
            </div>

        </div>

        <!-- Mobile catalog filters -->
        <form method="GET" action="{{ route('home') }}#katalog" class="md:hidden border-t border-[#E8DFD5] px-4 py-2 overflow-x-auto">
            @foreach (request()->except(['page', 'category', 'store', 'availability']) as $key => $value)
                @if (is_scalar($value))
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endif
            @endforeach
            <div class="flex min-w-max items-center gap-2">
                <label class="sr-only" for="mobile-category">Kategori</label>
                <select id="mobile-category" name="category" onchange="this.form.submit()" class="h-9 rounded-lg border-[#E8DFD5] bg-[#FAF7F2] py-0 pl-2 pr-7 text-xs font-semibold text-[#26211D] focus:border-[#B85032] focus:ring-[#B85032]">
                    <option value="">Kategori</option>
                    @foreach ($headerCategories as $category)
                        <option value="{{ $category->slug }}" @selected(request('category') === $category->slug)>{{ $category->name }}</option>
                    @endforeach
                </select>
                <label class="sr-only" for="mobile-availability">Ketersediaan</label>
                <select id="mobile-availability" name="availability" onchange="this.form.submit()" class="h-9 rounded-lg border-[#E8DFD5] bg-[#FAF7F2] py-0 pl-2 pr-7 text-xs font-semibold text-[#26211D] focus:border-[#B85032] focus:ring-[#B85032]">
                    <option value="">Ketersediaan</option>
                    <option value="ready_stock" @selected(request('availability') === 'ready_stock')>Ready Stock</option>
                    <option value="pre_order" @selected(request('availability') === 'pre_order')>Pre-Order</option>
                </select>
                <label class="sr-only" for="mobile-store">Lapak Pengrajin</label>
                <select id="mobile-store" name="store" onchange="this.form.submit()" class="h-9 rounded-lg border-[#E8DFD5] bg-[#FAF7F2] py-0 pl-2 pr-7 text-xs font-semibold text-[#26211D] focus:border-[#B85032] focus:ring-[#B85032]">
                    <option value="">Lapak Pengrajin</option>
                    @foreach ($headerStores as $store)
                        <option value="{{ $store->slug }}" @selected(request('store') === $store->slug)>{{ $store->name }}</option>
                    @endforeach
                </select>
                @if (request()->anyFilled(['q', 'category', 'availability', 'store', 'sort']))
                    <a href="{{ route('home') }}#katalog" class="inline-flex h-9 items-center rounded-lg px-2.5 text-xs font-bold text-[#B85032] hover:bg-[#FCE9D9]">Reset</a>
                @endif
            </div>
        </form>

        <div class="hidden md:block border-t border-[#E8DFD5]">
            <nav class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-11 flex items-center gap-2 text-sm font-medium" aria-label="Filter katalog">
                @php
                    $activeCategory = $headerCategories->firstWhere('slug', request('category'));
                    $activeStore = $headerStores->firstWhere('slug', request('store'));
                    $availabilityLabels = ['ready_stock' => 'Ready Stock', 'pre_order' => 'Pre-Order'];
                @endphp

                <div class="relative group">
                    <button type="button" class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 {{ $activeCategory ? 'bg-[#FCE9D9] text-[#963D24]' : 'text-[#26211D] hover:bg-[#FAF7F2]' }}">
                        <span class="text-base leading-none">☰</span> {{ $activeCategory?->name ?? 'Semua Kategori' }}
                    </button>
                    <div class="invisible absolute left-0 top-full z-50 w-56 pt-1 opacity-0 transition duration-150 group-hover:visible group-hover:opacity-100 group-focus-within:visible group-focus-within:opacity-100">
                        <div class="overflow-hidden rounded-xl border border-[#E8DFD5] bg-white py-1.5 shadow-lg">
                            <a href="{{ route('home', request()->except(['page', 'category'])) }}" class="block px-4 py-2 text-sm {{ !request('category') ? 'bg-[#FAF7F2] font-semibold text-[#B85032]' : 'text-[#26211D] hover:bg-[#FAF7F2]' }}">Semua Produk</a>
                            @foreach ($headerCategories as $category)
                                <a href="{{ route('home', array_merge(request()->except(['page', 'category']), ['category' => $category->slug])) }}" class="block px-4 py-2 text-sm {{ request('category') === $category->slug ? 'bg-[#FAF7F2] font-semibold text-[#B85032]' : 'text-[#26211D] hover:bg-[#FAF7F2]' }}">{{ $category->name }}</a>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="relative group">
                    <button type="button" class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 {{ request('availability') ? 'bg-[#FCE9D9] text-[#963D24]' : 'text-[#26211D] hover:bg-[#FAF7F2]' }}">
                        <span class="text-base leading-none">☰</span> {{ $availabilityLabels[request('availability')] ?? 'Ketersediaan' }}
                    </button>
                    <div class="invisible absolute left-0 top-full z-50 w-48 pt-1 opacity-0 transition duration-150 group-hover:visible group-hover:opacity-100 group-focus-within:visible group-focus-within:opacity-100">
                        <div class="overflow-hidden rounded-xl border border-[#E8DFD5] bg-white py-1.5 shadow-lg">
                            <a href="{{ route('home', request()->except(['page', 'availability'])) }}" class="block px-4 py-2 text-sm {{ !request('availability') ? 'bg-[#FAF7F2] font-semibold text-[#B85032]' : 'text-[#26211D] hover:bg-[#FAF7F2]' }}">Semua Status</a>
                            <a href="{{ route('home', array_merge(request()->except(['page', 'availability']), ['availability' => 'ready_stock'])) }}" class="block px-4 py-2 text-sm {{ request('availability') === 'ready_stock' ? 'bg-[#FAF7F2] font-semibold text-[#B85032]' : 'text-[#26211D] hover:bg-[#FAF7F2]' }}">Ready Stock</a>
                            <a href="{{ route('home', array_merge(request()->except(['page', 'availability']), ['availability' => 'pre_order'])) }}" class="block px-4 py-2 text-sm {{ request('availability') === 'pre_order' ? 'bg-[#FAF7F2] font-semibold text-[#B85032]' : 'text-[#26211D] hover:bg-[#FAF7F2]' }}">Pre-Order</a>
                        </div>
                    </div>
                </div>

                <div class="relative group">
                    <button type="button" class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 {{ $activeStore ? 'bg-[#FCE9D9] text-[#963D24]' : 'text-[#26211D] hover:bg-[#FAF7F2]' }}">
                        <span class="text-base leading-none">☰</span> {{ $activeStore?->name ?? 'Lapak Pengrajin' }}
                    </button>
                    <div class="invisible absolute left-0 top-full z-50 w-72 pt-1 opacity-0 transition duration-150 group-hover:visible group-hover:opacity-100 group-focus-within:visible group-focus-within:opacity-100">
                        <div class="overflow-hidden rounded-xl border border-[#E8DFD5] bg-white shadow-lg">
                            <div class="max-h-80 overflow-y-auto py-1.5">
                                @foreach ($headerStores as $store)
                                    <div class="flex items-center justify-between gap-3 px-4 py-2.5 hover:bg-[#FAF7F2]">
                                        <a href="{{ route('store.show', $store->slug) }}" class="min-w-0 truncate text-sm font-semibold text-[#26211D] hover:text-[#B85032]">{{ $store->name }}</a>
                                        <div class="flex shrink-0 items-center gap-3 text-xs font-semibold">
                                            <a href="{{ route('store.show', $store->slug) }}" class="text-[#B85032] hover:underline">Profil</a>
                                            <a href="{{ route('home', array_merge(request()->except(['page', 'store']), ['store' => $store->slug])) }}" class="text-[#2E6F40] hover:underline">Produk</a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            @if (request('store'))
                                <a href="{{ route('home', request()->except(['page', 'store'])) }}" class="block border-t border-[#E8DFD5] px-4 py-2.5 text-xs font-semibold text-[#6E655F] hover:bg-[#FAF7F2]">Tampilkan semua lapak</a>
                            @endif
                        </div>
                    </div>
                </div>

                @if (request()->anyFilled(['q', 'category', 'availability', 'store', 'sort']))
                    <a href="{{ route('home') }}" class="ml-1 rounded-lg px-3 py-2 text-sm font-semibold text-[#B85032] hover:bg-[#FCE9D9]">Reset Filter</a>
                @endif
            </nav>
        </div>
    </header>

    <!-- Flash Alerts -->
    <div class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 mt-4 space-y-2">
        @if (session('success'))
            <div class="rounded-xl bg-[#EBF5EE] border border-[#2E6F40]/30 text-[#2E6F40] px-4 py-3 text-sm font-medium">
                {{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="rounded-xl bg-red-50 border border-red-200 text-red-800 px-4 py-3 text-sm font-medium">
                {{ session('error') }}
            </div>
        @endif
        @if (session('info'))
            <div class="rounded-xl bg-[#FEF3C7] border border-[#B45309]/30 text-[#B45309] px-4 py-3 text-sm font-medium">
                {{ session('info') }}
            </div>
        @endif
        @if ($errors->any())
            <div class="rounded-xl bg-red-50 border border-red-200 text-red-800 px-4 py-3 text-sm">
                <p class="font-semibold mb-1">Periksa kembali isian Anda:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    <!-- Main Content -->
    <main class="flex-1 max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-6">
        {{ $slot }}
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-[#E8DFD5] mt-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 text-sm text-[#6E655F]">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/logo-mark.jpeg') }}" alt="Logo KriyaDesa" width="40" height="40" class="w-10 h-10 shrink-0 rounded-xl object-cover border border-[#E8DFD5]">
                <div>
                    <p class="font-bold text-[#26211D]">KriyaDesa — Sentra Gerabah BUMDes</p>
                    <p class="text-xs mt-1">1 BUMDes — Banyak Lapak — Khusus Gerabah. Pengemasan peti kayu & kontrol kualitas terpusat di Gudang BUMDes.</p>
                </div>
            </div>
            <div class="text-xs">
                Pembayaran Aman via Direct QRIS (Escrow BUMDes)
            </div>
        </div>
    </footer>
</body>
</html>
