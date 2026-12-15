@props(['title' => 'Operasional BUMDes — KriyaDesa'])

<x-kriyadesa-layout :title="$title">
    <div class="flex flex-col lg:flex-row gap-6">
        <aside class="lg:w-60 shrink-0">
            <div class="bg-white border border-[#E8DFD5] rounded-2xl p-4 space-y-3">
                <div class="pb-3 border-b border-[#E8DFD5]">
                    <p class="text-xs text-[#6E655F]">Panel Operasional</p>
                    <p class="font-bold text-[#26211D]">BUMDes KriyaDesa</p>
                </div>

                <nav class="space-y-1 text-sm font-medium">
                    <a href="{{ route('warehouse.qc.index') }}" class="block px-3 py-2 rounded-xl {{ request()->routeIs('warehouse.*') ? 'bg-[#B85032] text-white' : 'text-[#26211D] hover:bg-[#FAF7F2]' }}">
                        {{ auth()->user()?->role === 'admin_bumdes' ? 'Monitoring QC Gudang' : 'Gudang QC & Resi' }}
                    </a>
                    @if (auth()->user()?->role === 'admin_bumdes')
                        <a href="{{ route('admin.payouts.index') }}" class="block px-3 py-2 rounded-xl {{ request()->routeIs('admin.payouts.*') ? 'bg-[#B85032] text-white' : 'text-[#26211D] hover:bg-[#FAF7F2]' }}">
                            Pencairan Dana Lapak
                        </a>
                        <a href="{{ route('admin.disputes.index') }}" class="block px-3 py-2 rounded-xl {{ request()->routeIs('admin.disputes.*') ? 'bg-[#B85032] text-white' : 'text-[#26211D] hover:bg-[#FAF7F2]' }}">
                            Moderasi Komplain
                        </a>
                        <a href="{{ route('admin.stores.index') }}" class="block px-3 py-2 rounded-xl {{ request()->routeIs('admin.stores.*') ? 'bg-[#B85032] text-white' : 'text-[#26211D] hover:bg-[#FAF7F2]' }}">
                            Verifikasi & Operator Lapak
                        </a>
                    @endif
                </nav>
            </div>
        </aside>

        <div class="flex-1 min-w-0">
            {{ $slot }}
        </div>
    </div>
</x-kriyadesa-layout>
