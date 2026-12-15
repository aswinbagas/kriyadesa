@php
    $userRole = auth()->user()?->role;
    $isWarehouseStaff = $userRole === 'warehouse_staff';
    $isAdmin = $userRole === 'admin_bumdes';
@endphp

<x-admin-layout :title="$isAdmin ? 'Monitoring QC Gudang — KriyaDesa' : 'Gudang QC & Pengiriman — KriyaDesa'">
    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-[#26211D]">
                    {{ $isAdmin ? 'Monitoring & Verifikasi QC Gudang BUMDes' : 'Panel Gudang BUMDes (QC & Packing Kayu)' }}
                </h1>
                <p class="text-sm text-[#6E655F]">
                    @if ($isAdmin)
                        Pantau antrean packing kayu, tinjau foto bukti QC dari staf gudang, atau tolak QC jika barang tidak layak kirim.
                    @else
                        Periksa keutuhan fisik gerabah yang disetor pengrajin, unggah foto bukti QC sebelum dipeti kayu, input nomor resi, atau kembalikan ke pengrajin jika tidak layak.
                    @endif
                </p>
            </div>

            <span class="px-3 py-1.5 rounded-xl text-xs font-semibold border border-[#E8DFD5] bg-white text-[#26211D]">
                Mode: {{ $isAdmin ? 'Pengawas (Admin BUMDes)' : 'Eksekutor (Staff Gudang)' }}
            </span>
        </div>

        <!-- Antrean Packing -->
        <section class="space-y-4">
            <h2 class="font-bold text-base text-[#26211D]">Antrean Pemeriksaan & Packing Kayu ({{ $queueOrders->count() }})</h2>

            @forelse ($queueOrders as $order)
                <div class="bg-white border {{ $order->qc_rejection_reason ? 'border-red-300' : 'border-[#E8DFD5]' }} rounded-2xl p-5 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[#E8DFD5]">
                        <div>
                            <p class="font-bold text-sm text-[#26211D]">{{ $order->sub_order_number }} — {{ $order->store->name }}</p>
                            <p class="text-xs text-[#6E655F]">
                                Tujuan: <strong>{{ $order->parentOrder->shipping_address_snapshot['city_name'] ?? '-' }}</strong> ({{ $order->parentOrder->shipping_address_snapshot['recipient_name'] ?? '-' }}) •
                                Ekspedisi: <strong>{{ $order->shipping_courier }} ({{ $order->shipping_service }})</strong>
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($order->qc_rejection_reason)
                                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700">
                                    QC Ditolak Admin — Perlu Tindak Lanjut
                                </span>
                            @elseif ($order->warehouse_qc_photo_url)
                                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-[#EBF5EE] text-[#2E6F40]">
                                    Foto QC Terunggah
                                </span>
                            @else
                                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-[#FEF3C7] text-[#B45309]">
                                    Menunggu Foto QC
                                </span>
                            @endif
                        </div>
                    </div>

                    @if ($order->qc_rejection_reason)
                        <div class="p-3.5 rounded-xl bg-red-50 border border-red-200 text-xs text-red-800 space-y-1">
                            <p class="font-bold">
                                QC Ditolak oleh {{ $order->qcRejectedBy?->name ?? 'Admin BUMDes' }}
                                @if ($order->qc_rejected_at)
                                    ({{ $order->qc_rejected_at->format('d/m/Y H:i') }})
                                @endif
                            </p>
                            <p><strong>Alasan:</strong> {{ $order->qc_rejection_reason }}</p>
                            @if ($isWarehouseStaff)
                                <p class="text-[11px] text-red-700">Silakan periksa ulang fisik barang lalu unggah foto QC baru, atau kembalikan pesanan ini ke pengrajin.</p>
                            @endif
                        </div>
                    @endif

                    <div class="text-xs space-y-1">
                        @foreach ($order->items as $item)
                            <div class="flex justify-between">
                                <span>{{ $item->product_name_snapshot }} × <strong>{{ $item->quantity }}</strong></span>
                                <span class="font-semibold text-[#B45309]">{{ $item->crate_count_snapshot }} Peti Kayu</span>
                            </div>
                        @endforeach
                    </div>

                    @if ($isWarehouseStaff)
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

                        <!-- Kembalikan ke Seller (Staff Gudang) -->
                        <div x-data="{ openReturn: false }" class="pt-2">
                            <button type="button" @click="openReturn = !openReturn" class="text-xs font-semibold text-red-700 hover:underline">
                                <span x-show="!openReturn">Barang cacat/tidak lolos QC? Kembalikan ke Pengrajin &rarr;</span>
                                <span x-show="openReturn" x-cloak>Tutup form pengembalian</span>
                            </button>

                            <form x-show="openReturn" x-cloak method="POST" action="{{ route('warehouse.qc.return-seller', $order) }}" class="mt-3 p-4 rounded-xl bg-red-50/70 border border-red-200 space-y-2.5">
                                @csrf
                                <p class="text-xs font-bold text-red-800">Kembalikan Pesanan ke Pengrajin (Seller)</p>
                                <p class="text-[11px] text-red-700">Status pesanan akan dikembalikan ke tahap Produksi / Penyiapan agar pengrajin memperbaiki atau mengganti unit gerabah.</p>
                                <textarea name="warehouse_return_reason" rows="2" required placeholder="Tuliskan alasan pengembalian (misal: bibir guci retak saat dicek di gudang, mohon ganti unit baru)..." class="w-full rounded-xl border-red-200 bg-white text-xs"></textarea>
                                <button type="submit" class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-semibold">
                                    Kembalikan ke Seller
                                </button>
                            </form>
                        </div>
                    @elseif ($isAdmin)
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-3 border-t border-[#E8DFD5]">
                            <!-- Preview Foto QC (Read-Only untuk Admin) -->
                            <div class="p-4 rounded-xl bg-[#FAF7F2] border border-[#E8DFD5] space-y-2">
                                <p class="text-xs font-bold text-[#26211D]">Foto Bukti QC dari Staff Gudang</p>
                                @if ($order->warehouse_qc_photo_url)
                                    <a href="{{ asset($order->warehouse_qc_photo_url) }}" target="_blank" class="block">
                                        <img src="{{ asset($order->warehouse_qc_photo_url) }}" alt="Foto QC" class="w-full h-44 object-cover rounded-lg border border-[#E8DFD5]">
                                    </a>
                                    <div class="flex items-center justify-between text-[11px] text-[#6E655F]">
                                        <span>Diunggah oleh: <strong>{{ $order->warehouseStaff?->name ?? 'Staff Gudang' }}</strong></span>
                                        <a href="{{ asset($order->warehouse_qc_photo_url) }}" target="_blank" class="text-[#B85032] font-semibold underline">Perbesar Foto</a>
                                    </div>
                                @else
                                    <div class="py-8 px-4 text-center rounded-lg border border-dashed border-[#E8DFD5] bg-white">
                                        <p class="text-xs text-[#6E655F]">Belum ada foto bukti QC.</p>
                                        <p class="text-[11px] text-[#9A8F87] mt-0.5">Menunggu Staff Gudang mengunggah foto QC fisik.</p>
                                    </div>
                                @endif
                            </div>

                            <!-- Aksi Tolak QC (Hanya muncul jika foto QC sudah diunggah) -->
                            <div class="p-4 rounded-xl bg-[#FAF7F2] border border-[#E8DFD5] flex flex-col justify-between">
                                @if ($order->warehouse_qc_photo_url)
                                    <form method="POST" action="{{ route('warehouse.qc.reject', $order) }}" class="space-y-2.5">
                                        @csrf
                                        <p class="text-xs font-bold text-red-800">Tinjauan Pengawas — Tolak Hasil QC</p>
                                        <p class="text-[11px] text-[#6E655F]">Jika foto tidak jelas atau fisik gerabah tampak cacat, tolak QC agar Staff Gudang memeriksa ulang atau mengembalikan ke pengrajin.</p>
                                        <textarea name="qc_rejection_reason" rows="3" required placeholder="Contoh: Foto buram / terlihat retak rambut pada bagian leher guci..." class="w-full rounded-xl border-[#E8DFD5] bg-white text-xs"></textarea>
                                        <button type="submit" class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-semibold">
                                            Tolak QC
                                        </button>
                                    </form>
                                @else
                                    <div class="my-auto text-center py-4">
                                        <p class="text-xs font-semibold text-[#26211D]">Menunggu Verifikasi Lapangan</p>
                                        <p class="text-[11px] text-[#6E655F] mt-1">Tombol <strong>Tolak QC</strong> akan tersedia setelah Staff Gudang mengunggah foto bukti QC.</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif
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
                            <th class="px-3 py-2">Petugas Gudang</th>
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
                                <td class="px-3 py-2 text-[#26211D]">{{ $ship->warehouseStaff?->name ?? '-' }}</td>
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
                                <td colspan="6" class="px-3 py-6 text-center text-[#6E655F]">Belum ada riwayat pengiriman.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-admin-layout>
