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
        $cartCount = $user ? \App\Models\CartItem::where('user_id', $user->id)->sum('quantity') : 0;
        $hasSellerAccess = $user && (
            $user->role === 'seller' ||
            (in_array($user->role, ['admin_bumdes', 'warehouse_staff'], true) && $user->storeOperators()->exists())
        );
    @endphp

    <!-- Navbar -->
    <header class="sticky top-0 z-40 bg-white border-b border-[#E8DFD5]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16 gap-4" x-data="{ mobileOpen: false }">
                <!-- Brand -->
                <div class="flex items-center gap-6">
                    <a href="{{ route('home') }}" class="flex items-center gap-2.5 shrink-0">
                        <img src="{{ asset('images/logo-mark.jpeg') }}" alt="Logo KriyaDesa" width="40" height="40" class="w-10 h-10 shrink-0 rounded-xl object-cover border border-[#E8DFD5] shadow-sm">
                        <div class="leading-tight">
                            <span class="block font-bold text-lg tracking-tight text-[#26211D]">KriyaDesa</span>
                            <span class="block text-[11px] text-[#6E655F] font-medium">Sentra Gerabah BUMDes</span>
                        </div>
                    </a>

                    <nav class="hidden md:flex items-center gap-5 text-sm font-medium">
                        <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'text-[#B85032] font-semibold' : 'text-[#6E655F] hover:text-[#26211D]' }}">
                            Katalog Gerabah
                        </a>
                        <a href="{{ route('home') }}#profil-desa" class="text-[#6E655F] hover:text-[#26211D]">
                            Profil Desa
                        </a>
                        @auth
                            <a href="{{ route('buyer.orders.index') }}" class="{{ request()->routeIs('buyer.orders.*') ? 'text-[#B85032] font-semibold' : 'text-[#6E655F] hover:text-[#26211D]' }}">
                                Pesanan Saya
                            </a>
                            @if ($hasSellerAccess)
                                <a href="{{ route('seller.dashboard') }}" class="{{ request()->routeIs('seller.*') ? 'text-[#B85032] font-semibold' : 'text-[#6E655F] hover:text-[#26211D]' }}">
                                    Seller Center
                                </a>
                            @endif
                        @endauth
                    </nav>
                </div>

                <!-- Right Actions -->
                <div class="flex items-center gap-3">
                    <a href="{{ route('cart.index') }}" aria-label="Keranjang" title="Keranjang" class="relative inline-flex items-center justify-center w-10 h-10 rounded-xl border border-[#E8DFD5] bg-[#FAF7F2] hover:bg-[#F3ECE2] text-[#26211D] transition">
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
                        <a href="{{ route('login') }}" class="px-3.5 py-2 rounded-xl text-sm font-medium text-[#26211D] hover:bg-[#FAF7F2]">Masuk</a>
                        <a href="{{ route('register') }}" class="px-4 py-2 rounded-xl bg-[#B85032] hover:bg-[#963D24] text-white text-sm font-semibold transition">Daftar</a>
                    @endauth

                    <button @click="mobileOpen = !mobileOpen" type="button" class="md:hidden p-2 rounded-lg border border-[#E8DFD5] text-[#26211D]">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Mobile Nav -->
            <div x-show="false" id="mobile-nav" class="md:hidden"></div>
        </div>
    </header>

    <!-- Mobile Quick Bar -->
    @auth
        <div class="md:hidden bg-white border-b border-[#E8DFD5] px-4 py-2 flex items-center gap-3 overflow-x-auto text-xs font-medium whitespace-nowrap">
            <a href="{{ route('home') }}" class="px-2.5 py-1 rounded-lg bg-[#FAF7F2] text-[#26211D]">Katalog</a>
            <a href="{{ route('buyer.orders.index') }}" class="px-2.5 py-1 rounded-lg bg-[#FAF7F2] text-[#26211D]">Pesanan</a>
            @if ($hasSellerAccess)
                <a href="{{ route('seller.dashboard') }}" class="px-2.5 py-1 rounded-lg bg-[#FAF7F2] text-[#B85032]">Seller Center</a>
            @endif
        </div>
    @endauth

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
