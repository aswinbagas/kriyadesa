<x-kriyadesa-layout :title="'Detail Pesanan ' . $subOrder->sub_order_number">
    <div class="mb-4">
        <a href="{{ route('buyer.orders.index') }}" class="text-xs font-semibold text-[#B85032] hover:underline">&larr; Kembali ke Pesanan Saya</a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-8 space-y-5">
            <!-- Header Card -->
            <div class="bg-white border border-[#E8DFD5] rounded-2xl p-5 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h1 class="text-xl font-bold text-[#26211D]">{{ $subOrder->sub_order_number }}</h1>
                        <p class="text-xs text-[#6E655F]">Lapak: <strong>{{ $subOrder->store->name }}</strong> • Invoice {{ $subOrder->parentOrder->invoice_number }}</p>
                    </div>
                    <span class="px-3 py-1 rounded-full text-xs font-semibold bg-[#FEF3C7] text-[#B45309]">
                        {{ $subOrder->status_label }}
                    </span>
                </div>

                @if ($subOrder->tracking_number)
                    <div class="p-3 rounded-xl bg-[#EBF5EE] border border-[#2E6F40]/20 text-xs text-[#2E6F40]">
                        Dikirim via <strong>{{ $subOrder->shipping_courier }} ({{ $subOrder->shipping_service }})</strong> — Nomor Resi: <strong class="font-mono">{{ $subOrder->tracking_number }}</strong>
                    </div>
                @endif

                @if ($subOrder->status === 'cancelled' && $subOrder->cancellation_reason)
                    <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-xs text-red-800 space-y-1">
                        <p class="font-bold">Pesanan Dibatalkan oleh Lapak</p>
                        <p><strong>Alasan:</strong> {{ $subOrder->cancellation_reason }}</p>
                        <p class="text-[11px] text-red-700">Status dana: {{ $subOrder->payout_status_label }}.</p>
                    </div>
                @endif
            </div>

            <!-- Items & Reviews -->
            <div class="bg-white border border-[#E8DFD5] rounded-2xl p-5 space-y-4">
                <h2 class="font-bold text-base text-[#26211D]">Daftar Produk & Ulasan</h2>
                <div class="divide-y divide-[#E8DFD5]">
                    @foreach ($subOrder->items as $item)
                        <div class="py-4 first:pt-0 last:pb-0 space-y-3">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="font-bold text-sm text-[#26211D]">{{ $item->product_name_snapshot }}</p>
                                    <p class="text-xs text-[#6E655F]">
                                        {{ $item->quantity }} pcs × Rp {{ number_format((float) $item->unit_price_snapshot, 0, ',', '.') }}
                                        @if ($item->use_wooden_crate)
                                            • {{ $item->crate_count_snapshot }} peti kayu (Rp {{ number_format((float) $item->wooden_crate_fee_snapshot, 0, ',', '.') }})
                                        @endif
                                    </p>
                                </div>
                                <span class="font-bold text-sm text-[#B85032]">
                                    Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}
                                </span>
                            </div>

                            @if ($subOrder->status === 'completed')
                                @if ($item->review)
                                    <div class="p-3 rounded-xl bg-[#FAF7F2] border border-[#E8DFD5] text-xs">
                                        <p class="font-bold text-[#B45309]">Ulasan Anda: ★ {{ $item->review->rating }}/5</p>
                                        <p class="text-[#26211D] mt-0.5">{{ $item->review->comment }}</p>
                                    </div>
                                @else
                                    <form method="POST" action="{{ route('buyer.orders.review', $item) }}" enctype="multipart/form-data" class="p-3 rounded-xl bg-[#FAF7F2] border border-[#E8DFD5] space-y-2">
                                        @csrf
                                        <p class="text-xs font-bold text-[#26211D]">Beri Ulasan Produk Ini</p>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                            <select name="rating" required class="rounded-lg border-[#E8DFD5] text-xs">
                                                <option value="5">★★★★★ (5 - Sangat Bagus)</option>
                                                <option value="4">★★★★ (4 - Bagus)</option>
                                                <option value="3">★★★ (3 - Cukup)</option>
                                                <option value="2">★★ (2 - Kurang)</option>
                                                <option value="1">★ (1 - Buruk)</option>
                                            </select>
                                            <input type="file" name="photo" accept="image/*" class="text-xs">
                                        </div>
                                        <input type="text" name="comment" placeholder="Bagikan pengalaman kualitas gerabah & packing..." class="w-full rounded-lg border-[#E8DFD5] text-xs">
                                        <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-[#B85032] text-white text-xs font-semibold">
                                            Kirim Ulasan
                                        </button>
                                    </form>
                                @endif
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Dispute Section -->
            @if ($subOrder->dispute)
                <div class="bg-white border border-red-200 rounded-2xl p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="font-bold text-base text-red-800">Status Komplain Barang Pecah</h2>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-700 uppercase">
                            {{ $subOrder->dispute->status }}
                        </span>
                    </div>
                    <p class="text-sm text-[#26211D]"><strong>Alasan:</strong> {{ $subOrder->dispute->reason }}</p>
                    <video controls class="w-full max-h-64 rounded-xl bg-black">
                        <source src="{{ asset($subOrder->dispute->unboxing_video_url) }}">
                    </video>
                    @if ($subOrder->dispute->status === 'resolved')
                        <div class="p-3 rounded-xl bg-[#FAF7F2] border border-[#E8DFD5] text-xs space-y-1">
                            <p><strong>Keputusan Admin BUMDes:</strong> {{ strtoupper(str_replace('_', ' ', $subOrder->dispute->resolution_type)) }}</p>
                            @if ($subOrder->dispute->refund_amount > 0)
                                <p><strong>Nominal Refund:</strong> Rp {{ number_format((float) $subOrder->dispute->refund_amount, 0, ',', '.') }}</p>
                            @endif
                            <p><strong>Catatan:</strong> {{ $subOrder->dispute->admin_notes }}</p>
                        </div>
                    @endif
                </div>
            @elseif ($subOrder->status === 'shipped')
                <div class="bg-white border border-[#E8DFD5] rounded-2xl p-5 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="font-bold text-base text-[#26211D]">Konfirmasi Penerimaan Barang</h2>
                            <p class="text-xs text-[#6E655F]">Klik terima jika gerabah sampai utuh, atau ajukan komplain dengan video unboxing jika pecah.</p>
                        </div>
                        <form method="POST" action="{{ route('buyer.orders.confirm', $subOrder) }}">
                            @csrf
                            <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#2E6F40] hover:bg-[#245732] text-white text-xs font-semibold">
                                Pesanan Diterima Utuh
                            </button>
                        </form>
                    </div>

                    <form method="POST" action="{{ route('buyer.orders.dispute', $subOrder) }}" enctype="multipart/form-data" class="pt-4 border-t border-[#E8DFD5] space-y-3">
                        @csrf
                        <p class="text-xs font-bold text-red-700">Ajukan Komplain Barang Pecah (Wajib Video Unboxing)</p>
                        <textarea name="reason" rows="2" required placeholder="Jelaskan bagian gerabah yang pecah / rusak..." class="w-full rounded-xl border-[#E8DFD5] text-sm"></textarea>
                        <div>
                            <label class="block text-xs font-medium text-[#26211D] mb-1">Unggah Video Unboxing (MP4/WebM/MOV, maks 50MB)</label>
                            <input type="file" name="unboxing_video" accept="video/*" required class="text-xs">
                        </div>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-semibold">
                            Kirim Komplain & Video Unboxing
                        </button>
                    </form>
                </div>
            @endif
        </div>

        <!-- Right Column: QC Photo & Summary -->
        <div class="lg:col-span-4 space-y-5">
            <div class="bg-white border border-[#E8DFD5] rounded-2xl p-5 space-y-3">
                <h2 class="font-bold text-sm text-[#26211D]">Foto Bukti QC Gudang BUMDes</h2>
                @if ($subOrder->warehouse_qc_photo_url)
                    <img src="{{ asset($subOrder->warehouse_qc_photo_url) }}" alt="Foto QC Gudang" class="w-full rounded-xl border border-[#E8DFD5] object-cover">
                    <p class="text-[11px] text-[#6E655F]">Diperiksa sebelum dipeti kayu oleh staf gudang.</p>
                @else
                    <p class="text-xs text-[#6E655F]">Belum ada foto QC gudang (barang belum memasuki tahap packing gudang).</p>
                @endif
            </div>

            <div class="bg-white border border-[#E8DFD5] rounded-2xl p-5 space-y-2 text-xs">
                <h2 class="font-bold text-sm text-[#26211D] mb-2">Rincian Biaya Sub-Order</h2>
                <div class="flex justify-between text-[#6E655F]">
                    <span>Subtotal Produk</span>
                    <strong class="text-[#26211D]">Rp {{ number_format((float) $subOrder->subtotal_product, 0, ',', '.') }}</strong>
                </div>
                <div class="flex justify-between text-[#6E655F]">
                    <span>Packing Peti Kayu</span>
                    <strong class="text-[#B45309]">Rp {{ number_format((float) $subOrder->wooden_crate_cost, 0, ',', '.') }}</strong>
                </div>
                <div class="flex justify-between text-[#6E655F]">
                    <span>Ongkos Kirim</span>
                    <strong class="text-[#26211D]">Rp {{ number_format((float) $subOrder->shipping_cost, 0, ',', '.') }}</strong>
                </div>
                <div class="pt-2 border-t border-[#E8DFD5] flex justify-between text-sm font-bold">
                    <span>Total Lapak</span>
                    <span class="text-[#B85032]">
                        Rp {{ number_format((float) $subOrder->subtotal_product + (float) $subOrder->wooden_crate_cost + (float) $subOrder->shipping_cost, 0, ',', '.') }}
                    </span>
                </div>
            </div>
        </div>
    </div>
</x-kriyadesa-layout>
