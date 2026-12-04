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
                </select>
            </form>
        </div>

        <div class="space-y-4">
            @forelse ($orders as $order)
                <div class="bg-white border border-[#E8DFD5] rounded-2xl p-5 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[#E8DFD5]">
                        <div>
                            <p class="font-bold text-sm text-[#26211D]">{{ $order->sub_order_number }}</p>
                            <p class="text-xs text-[#6E655F]">
                                Pembeli: <strong>{{ $order->parentOrder->buyer->name }}</strong> •
                                Kurir: {{ $order->shipping_courier }} ({{ $order->shipping_service }})
                            </p>
                        </div>
                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-[#FEF3C7] text-[#B45309]">
                            {{ $order->status_label }}
                        </span>
                    </div>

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

                        <div class="flex gap-2">
                            @if ($order->status === 'paid_waiting_seller')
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
