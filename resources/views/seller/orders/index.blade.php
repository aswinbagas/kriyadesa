<x-seller-layout title="Pesanan Masuk Lapak — KriyaDesa">
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-[#26211D]">Pesanan Masuk Lapak</h1>
                <p class="text-sm text-[#6E655F]">Terima pesanan yang sudah lunas, selesaikan produksi, lalu setor barang ke Gudang BUMDes.</p>
            </div>

            <form method="GET" action="{{ route('seller.orders.index') }}">
                <select name="status" onchange="this.form.submit()" class="rounded-xl border-[#E8DFD5] text-xs font-medium">
                    <option value="">Semua Status</option>
                    <option value="paid_waiting_seller" {{ $status === 'paid_waiting_seller' ? 'selected' : '' }}>Menunggu Konfirmasi</option>
                    <option value="in_production" {{ $status === 'in_production' ? 'selected' : '' }}>Dalam Produksi / Penyiapan</option>
                    <option value="at_warehouse_packing" {{ $status === 'at_warehouse_packing' ? 'selected' : '' }}>Di Gudang BUMDes</option>
                    <option value="shipped" {{ $status === 'shipped' ? 'selected' : '' }}>Dikirim</option>
                    <option value="completed" {{ $status === 'completed' ? 'selected' : '' }}>Selesai</option>
                    <option value="cancelled" {{ $status === 'cancelled' ? 'selected' : '' }}>Dibatalkan / Ditolak</option>
                </select>
            </form>
        </div>

        <div class="space-y-4">
            @forelse ($orders as $order)
                <div class="bg-white border border-[#E8DFD5] rounded-2xl p-5 space-y-3" x-data="{ openReject: false }">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[#E8DFD5]">
                        <div>
                            <p class="font-bold text-sm text-[#26211D]">{{ $order->sub_order_number }}</p>
                            <p class="text-xs text-[#6E655F]">
                                Pembeli: <strong>{{ $order->parentOrder->buyer->name }}</strong> •
                                Kurir: {{ $order->shipping_courier }} ({{ $order->shipping_service }})
                            </p>
                        </div>
                        <span class="px-3 py-1 rounded-full text-xs font-semibold {{ $order->status === 'cancelled' ? 'bg-red-100 text-red-700' : ($order->status === 'completed' ? 'bg-[#EBF5EE] text-[#2E6F40]' : 'bg-[#FEF3C7] text-[#B45309]') }}">
                            {{ $order->status_label }}
                        </span>
                    </div>

                    @if ($order->status === 'in_production' && $order->warehouse_return_reason)
                        <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-xs text-red-800 space-y-0.5">
                            <p class="font-bold">Dikembalikan dari Gudang BUMDes</p>
                            <p><strong>Alasan:</strong> {{ $order->warehouse_return_reason }}</p>
                            <p class="text-[11px] text-red-700">Silakan perbaiki atau ganti unit gerabah, lalu tandai setor ulang ke Gudang BUMDes.</p>
                        </div>
                    @endif

                    @if ($order->status === 'cancelled' && $order->cancellation_reason)
                        <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-xs text-red-800">
                            <p><strong>Alasan Penolakan Lapak:</strong> {{ $order->cancellation_reason }}</p>
                        </div>
                    @endif

                    <div class="space-y-1.5 text-xs">
                        @foreach ($order->items as $item)
                            <div class="flex justify-between">
                                <span>{{ $item->product_name_snapshot }} × <strong>{{ $item->quantity }}</strong> ({{ $item->crate_count_snapshot }} peti)</span>
                                <span class="font-semibold">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</span>
                            </div>
                        @endforeach
                    </div>

                    <div class="pt-3 border-t border-[#E8DFD5] flex flex-wrap items-center justify-between gap-3">
                        <div class="text-xs text-[#6E655F]">
                            Hak Bersih Lapak (setelah komisi 5%):
                            <strong class="text-[#2E6F40] text-sm">Rp {{ number_format((float) $order->net_seller_amount, 0, ',', '.') }}</strong>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            @if ($order->status === 'paid_waiting_seller')
                                <button type="button" @click="openReject = !openReject" class="px-4 py-2 rounded-xl border border-red-200 bg-red-50 hover:bg-red-100 text-red-700 text-xs font-semibold">
                                    Tolak Pesanan
                                </button>
                                <form method="POST" action="{{ route('seller.orders.accept', $order) }}">
                                    @csrf
                                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#B85032] hover:bg-[#963D24] text-white text-xs font-semibold">
                                        Terima & Mulai Produksi
                                    </button>
                                </form>
                            @elseif ($order->status === 'in_production')
                                <form method="POST" action="{{ route('seller.orders.deliver', $order) }}">
                                    @csrf
                                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#2E6F40] hover:bg-[#245732] text-white text-xs font-semibold">
                                        Tandai Disetor ke Gudang BUMDes
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>

                    @if ($order->status === 'paid_waiting_seller')
                        <form x-show="openReject" x-cloak method="POST" action="{{ route('seller.orders.reject', $order) }}" class="p-4 rounded-xl bg-red-50/70 border border-red-200 space-y-2.5">
                            @csrf
                            <p class="text-xs font-bold text-red-800">Konfirmasi Tolak Pesanan</p>
                            <p class="text-[11px] text-red-700">Pesanan yang ditolak akan dibatalkan, stok produk dikembalikan otomatis, dan dana pembeli ditandai untuk refund.</p>
                            <textarea name="cancellation_reason" rows="2" required placeholder="Tuliskan alasan penolakan (misal: stok bahan baku habis / antrean produksi penuh)..." class="w-full rounded-xl border-red-200 bg-white text-xs"></textarea>
                            <div class="flex items-center gap-2">
                                <button type="submit" class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-semibold">
                                    Kirim Penolakan
                                </button>
                                <button type="button" @click="openReject = false" class="px-3 py-2 rounded-xl border border-[#E8DFD5] bg-white text-xs font-semibold text-[#6E655F]">
                                    Batal
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            @empty
                <div class="bg-white border border-[#E8DFD5] rounded-2xl p-10 text-center text-sm text-[#6E655F]">
                    Belum ada pesanan untuk filter status ini.
                </div>
            @endforelse
        </div>

        {{ $orders->links() }}
    </div>
</x-seller-layout>
