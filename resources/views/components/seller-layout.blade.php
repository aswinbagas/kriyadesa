@props(['title' => 'Seller Center — KriyaDesa'])

<x-kriyadesa-layout :title="$title">
    @if (!empty($isStoreOperator) && $isStoreOperator && !empty($activeStore))
        <div class="mb-5 rounded-2xl bg-[#FEF3C7] border border-[#B45309]/40 px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-start gap-3">
                <span class="px-2.5 py-1 rounded-lg bg-[#B45309] text-white text-xs font-bold uppercase tracking-wide shrink-0">
                    Mode Operator BUMDes
                </span>
                <p class="text-sm text-[#26211D]">
                    Anda sedang membantu mengelola lapak <strong>{{ $activeStore->name }}</strong>. Akses informasi rekening bank pencairan dana dikunci (<em>read-only</em>).
                </p>
            </div>

            @if (!empty($accessibleStores) && $accessibleStores->count() > 1)
                <form method="GET" action="{{ url()->current() }}" class="shrink-0">
                    <select name="switch_store" onchange="this.form.submit()" class="rounded-xl border-[#E8DFD5] text-xs font-medium bg-white">
                        @foreach ($accessibleStores as $st)
                            <option value="{{ $st->id }}" {{ $st->id === $activeStore->id ? 'selected' : '' }}>
                                {{ $st->name }}
                            </option>
                        @endforeach
                    </select>
                </form>
            @endif
        </div>
    @endif

    <div class="flex flex-col lg:flex-row gap-6">
        <aside class="lg:w-60 shrink-0">
            <div class="bg-white border border-[#E8DFD5] rounded-2xl p-4 space-y-4">
                @if (!empty($activeStore))
                    <div class="pb-3 border-b border-[#E8DFD5]">
                        <p class="text-xs text-[#6E655F]">Lapak Aktif</p>
                        <p class="font-bold text-[#26211D] truncate">{{ $activeStore->name }}</p>
                        <span class="inline-block mt-1 text-[11px] font-semibold px-2 py-0.5 rounded-full {{ $activeStore->status === 'active' ? 'bg-[#EBF5EE] text-[#2E6F40]' : 'bg-[#FEF3C7] text-[#B45309]' }}">
                            {{ strtoupper($activeStore->status) }}
                        </span>
                    </div>
                @endif

                <nav class="space-y-1 text-sm font-medium">
                    @if (!empty($activeStore))
                        <a href="{{ route('seller.dashboard') }}" class="block px-3 py-2 rounded-xl {{ request()->routeIs('seller.dashboard') ? 'bg-[#B85032] text-white' : 'text-[#26211D] hover:bg-[#FAF7F2]' }}">
                            Ringkasan & Dana
                        </a>
                        <a href="{{ route('seller.products.index') }}" class="block px-3 py-2 rounded-xl {{ request()->routeIs('seller.products.*') ? 'bg-[#B85032] text-white' : 'text-[#26211D] hover:bg-[#FAF7F2]' }}">
                            Katalog Produk
                        </a>
                        <a href="{{ route('seller.orders.index') }}" class="block px-3 py-2 rounded-xl {{ request()->routeIs('seller.orders.*') ? 'bg-[#B85032] text-white' : 'text-[#26211D] hover:bg-[#FAF7F2]' }}">
                            Pesanan Masuk
                        </a>
                    @endif
                    <a href="{{ route('seller.settings.edit') }}" class="block px-3 py-2 rounded-xl {{ request()->routeIs('seller.settings.*') ? 'bg-[#B85032] text-white' : 'text-[#26211D] hover:bg-[#FAF7F2]' }}">
                        Pengaturan Lapak
                    </a>
                </nav>
            </div>
        </aside>

        <div class="flex-1 min-w-0">
            {{ $slot }}
        </div>
    </div>
</x-kriyadesa-layout>
