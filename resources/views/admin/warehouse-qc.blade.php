<x-admin-layout title="Gudang QC & Pengiriman — KriyaDesa">
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-[#26211D]">Panel Gudang BUMDes (QC & Packing Kayu)</h1>
            <p class="text-sm text-[#6E655F]">Periksa keutuhan fisik gerabah yang disetor pengrajin, unggah foto bukti QC sebelum dipeti kayu, lalu input nomor resi ekspedisi.</p>
        </div>

        <!-- Antrean Packing -->
        <section class="space-y-4">
            <h2 class="font-bold text-base text-[#26211D]">Antrean Pemeriksaan & Packing Kayu ({{ $queueOrders->count() }})</h2>

            @forelse ($queueOrders as $order)
                <div class="bg-white border border-[#E8DFD5] rounded-2xl p-5 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[#E8DFD5]">
                        <div>
                            <p class="font-bold text-sm text-[#26211D]">{{ $order->sub_order_number }} — {{ $order->store->name }}</p>
                            <p class="text-xs text-[#6E655F]">
                                Tujuan: <strong>{{ $order->parentOrder->shipping_address_snapshot['city_name'] ?? '-' }}</strong> ({{ $order->parentOrder->shipping_address_snapshot['recipient_name'] ?? '-' }}) •
                                Ekspedisi: <strong>{{ $order->shipping_courier }} ({{ $order->shipping_service }})</strong>
                            </p>
                        </div>
                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-[#FEF3C7] text-[#B45309]">
                            Antrean QC Gudang
                        </span>
                    </div>

                    <div class="text-xs space-y-1">
                        @foreach ($order->items as $item)
                            <div class="flex justify-between">
                                <span>{{ $item->product_name_snapshot }} × <strong>{{ $item->quantity }}</strong></span>
                                <span class="font-semibold text-[#B45309]">{{ $item->crate_count_snapshot }} Peti Kayu</span>
                            </div>
                        @endforeach
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-3 border-t border-[#E8DFD5]">
                        <!-- Upload Foto QC -->
                        <form method="POST" action="{{ route('warehouse.qc.photo', $order) }}" enctype="multipart/form-data" class="p-4 rounded-xl bg-[#FAF7F2] border border-[#E8DFD5] space-y-2">
                            @csrf
                            <p class="text-xs font-bold text-[#26211D]">1. Foto Bukti QC Sebelum Dipeti Kayu</p>
                            @if ($order->warehouse_qc_photo_url)
                                <img src="{{ asset($order->warehouse_qc_photo_url) }}" alt="Foto QC" class="w-full h-36 object-cover rounded-lg border border-[#E8DFD5]">
                                <p class="text-[11px] text-[#2E6F40] font-semibold">Foto QC sudah terunggah (unggah ulang jika perlu mengganti).</p>
                            @endif
                            <input type="file" name="qc_photo" accept="image/*" required class="text-xs w-full">
                            <button type="submit" class="px-3.5 py-2 rounded-xl bg-[#26211D] text-white text-xs font-semibold">
                                Unggah Foto QC
                            </button>
                        </form>

                        <!-- Input Resi -->
                        <form method="POST" action="{{ route('warehouse.qc.ship', $order) }}" enctype="multipart/form-data" class="p-4 rounded-xl bg-[#FAF7F2] border border-[#E8DFD5] space-y-2">
                            @csrf
                            <p class="text-xs font-bold text-[#26211D]">2. Input Nomor Resi Ekspedisi & Kirim</p>
                            <input type="text" name="tracking_number" required placeholder="Contoh: JNE-KD-882910234" class="w-full rounded-xl border-[#E8DFD5] text-sm bg-white">
                            @if (! $order->warehouse_qc_photo_url)
                                <div>
                                    <label class="block text-[11px] text-[#B45309] font-medium mb-1">Atau unggah foto QC langsung di sini:</label>
                                    <input type="file" name="qc_photo" accept="image/*" required class="text-xs w-full">
                                </div>
                            @endif
                            <button type="submit" class="px-4 py-2 rounded-xl bg-[#B85032] hover:bg-[#963D24] text-white text-xs font-semibold">
                                Simpan Resi & Tandai Dikirim
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="bg-white border border-[#E8DFD5] rounded-2xl p-8 text-center text-sm text-[#6E655F]">
                    Tidak ada antrean barang yang menunggu QC di gudang saat ini.
                </div>
            @endforelse
        </section>

        <!-- Riwayat Terkirim -->
        <section class="bg-white border border-[#E8DFD5] rounded-2xl p-5">
            <h2 class="font-bold text-base text-[#26211D] mb-4">Pengiriman Terbaru dari Gudang</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-[#FAF7F2] text-[#6E655F]">
                        <tr>
                            <th class="px-3 py-2">Sub-Order</th>
                            <th class="px-3 py-2">Lapak</th>
                            <th class="px-3 py-2">Ekspedisi & Resi</th>
                            <th class="px-3 py-2">Foto QC</th>
                            <th class="px-3 py-2">Waktu Kirim</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E8DFD5]">
                        @forelse ($shippedOrders as $ship)
                            <tr>
                                <td class="px-3 py-2 font-semibold">{{ $ship->sub_order_number }}</td>
                                <td class="px-3 py-2">{{ $ship->store->name }}</td>
                                <td class="px-3 py-2 font-mono">{{ $ship->shipping_courier }} — {{ $ship->tracking_number }}</td>
                                <td class="px-3 py-2">
                                    @if ($ship->warehouse_qc_photo_url)
                                        <a href="{{ asset($ship->warehouse_qc_photo_url) }}" target="_blank" class="text-[#B85032] underline">Lihat Foto QC</a>
                                    @endif
                                </td>
                                <td class="px-3 py-2 text-[#6E655F]">{{ $ship->shipped_at?->format('d/m/Y H:i') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-3 py-6 text-center text-[#6E655F]">Belum ada riwayat pengiriman.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-admin-layout>
