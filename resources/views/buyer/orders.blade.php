<x-kriyadesa-layout title="Pesanan Saya — KriyaDesa">
    <h1 class="text-2xl font-bold text-[#26211D] mb-1">Pesanan Saya</h1>
    <p class="text-sm text-[#6E655F] mb-6">Pantau status pembayaran QRIS, produksi gerabah, foto QC gudang, serta nomor resi per lapak.</p>

    @if ($orders->isEmpty())
        <div class="bg-white border border-[#E8DFD5] rounded-3xl p-12 text-center">
            <p class="text-lg font-bold text-[#26211D]">Belum ada pesanan</p>
            <p class="text-sm text-[#6E655F] mt-1">Mulai belanja gerabah dari pengrajin desa kami.</p>
            <a href="{{ route('home') }}" class="inline-block mt-4 px-5 py-2.5 rounded-xl bg-[#B85032] text-white text-sm font-semibold">Lihat Katalog</a>
        </div>
    @else
        <div class="space-y-6">
            @foreach ($orders as $parent)
                <div class="bg-white border border-[#E8DFD5] rounded-2xl overflow-hidden">
                    <div class="px-5 py-4 bg-[#FAF7F2] border-b border-[#E8DFD5] flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="font-bold text-sm text-[#26211D]">Invoice #{{ $parent->invoice_number }}</p>
                            <p class="text-xs text-[#6E655F]">{{ $parent->created_at->format('d M Y H:i') }} • Total: <strong class="text-[#B85032]">Rp {{ number_format((float) $parent->grand_total, 0, ',', '.') }}</strong></p>
                        </div>
                        <div class="flex items-center gap-2">
                            @if ($parent->payment_status === 'paid')
                                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-[#EBF5EE] text-[#2E6F40]">Lunas</span>
                            @elseif ($parent->payment_status === 'unpaid')
                                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-[#FEF3C7] text-[#B45309]">Menunggu Pembayaran</span>
                                <a href="{{ route('payment.show', $parent->invoice_number) }}" class="px-3.5 py-1.5 rounded-xl bg-[#B85032] hover:bg-[#963D24] text-white text-xs font-semibold">
                                    Bayar QRIS
                                </a>
                            @else
                                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700">{{ strtoupper($parent->payment_status) }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="divide-y divide-[#E8DFD5]">
                        @foreach ($parent->subOrders as $sub)
                            <div class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-bold text-sm text-[#26211D]">{{ $sub->store->name }}</span>
                                        <span class="text-xs text-[#6E655F]">({{ $sub->sub_order_number }})</span>
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ in_array($sub->status, ['completed']) ? 'bg-[#EBF5EE] text-[#2E6F40]' : (in_array($sub->status, ['disputed', 'cancelled']) ? 'bg-red-100 text-red-700' : 'bg-[#FEF3C7] text-[#B45309]') }}">
                                            {{ $sub->status_label }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-[#6E655F]">
                                        {{ $sub->items->pluck('product_name_snapshot')->join(', ') }}
                                    </p>
                                    @if ($sub->tracking_number)
                                        <p class="text-xs font-semibold text-[#2E6F40]">
                                            Resi {{ $sub->shipping_courier }}: <span class="font-mono">{{ $sub->tracking_number }}</span>
                                        </p>
                                    @endif
                                </div>

                                <div class="flex flex-wrap items-center gap-2 shrink-0">
                                    <a href="{{ route('buyer.orders.show', $sub) }}" class="px-3.5 py-2 rounded-xl border border-[#E8DFD5] text-xs font-semibold hover:bg-[#FAF7F2]">
                                        Detail & Aksi
                                    </a>
                                    @if ($sub->status === 'shipped')
                                        <form method="POST" action="{{ route('buyer.orders.confirm', $sub) }}">
                                            @csrf
                                            <button type="submit" class="px-3.5 py-2 rounded-xl bg-[#2E6F40] hover:bg-[#245732] text-white text-xs font-semibold">
                                                Pesanan Diterima
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-6">
            {{ $orders->links() }}
        </div>
    @endif
</x-kriyadesa-layout>
