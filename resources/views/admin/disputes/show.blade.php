<x-admin-layout :title="'Moderasi Komplain ' . $dispute->subOrder->sub_order_number">
    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <a href="{{ route('admin.disputes.index') }}" class="text-xs font-semibold text-[#B85032] hover:underline">&larr; Kembali ke Daftar Komplain</a>
                <h1 class="text-2xl font-bold text-[#26211D] mt-1">Moderasi {{ $dispute->subOrder->sub_order_number }}</h1>
                <p class="text-xs text-[#6E655F]">Lapak: {{ $dispute->subOrder->store->name }} • Pembeli: {{ $dispute->buyer->name }}</p>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-bold uppercase {{ $dispute->status === 'resolved' ? 'bg-[#EBF5EE] text-[#2E6F40]' : 'bg-red-100 text-red-700' }}">
                {{ $dispute->status }}
            </span>
        </div>

        <!-- Perbandingan Berdampingan: Foto QC Gudang vs Video Unboxing -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white border border-[#E8DFD5] rounded-2xl p-5 space-y-3">
                <h2 class="font-bold text-sm text-[#26211D]">1. Foto Bukti QC Gudang BUMDes (Sebelum Dipeti)</h2>
                @if ($dispute->subOrder->warehouse_qc_photo_url)
                    <img src="{{ asset($dispute->subOrder->warehouse_qc_photo_url) }}" alt="Foto QC Gudang" class="w-full max-h-80 object-contain rounded-xl bg-[#FAF7F2] border border-[#E8DFD5]">
                @else
                    <div class="p-8 rounded-xl bg-[#FAF7F2] text-center text-xs text-[#6E655F]">Tidak ada foto QC gudang.</div>
                @endif
                <p class="text-xs text-[#6E655F]">Resi: <strong class="font-mono">{{ $dispute->subOrder->tracking_number ?? '-' }}</strong></p>
            </div>

            <div class="bg-white border border-[#E8DFD5] rounded-2xl p-5 space-y-3">
                <h2 class="font-bold text-sm text-[#26211D]">2. Video Unboxing Pembeli</h2>
                <video controls class="w-full max-h-80 rounded-xl bg-black">
                    <source src="{{ asset($dispute->unboxing_video_url) }}">
                </video>
                <div class="p-3 rounded-xl bg-[#FAF7F2] border border-[#E8DFD5] text-xs">
                    <p class="font-bold text-[#26211D]">Keluhan Pembeli:</p>
                    <p class="text-[#6E655F] mt-0.5">{{ $dispute->reason }}</p>
                </div>
            </div>
        </div>

        <!-- Form Keputusan -->
        <div class="bg-white border border-[#E8DFD5] rounded-2xl p-6" x-data="{ resolution: 'rejected' }">
            @if ($dispute->status === 'resolved')
                <h2 class="font-bold text-base text-[#2E6F40] mb-2">Keputusan Sudah Ditetapkan</h2>
                <div class="text-sm space-y-1">
                    <p><strong>Resolusi:</strong> {{ strtoupper(str_replace('_', ' ', $dispute->resolution_type)) }}</p>
                    <p><strong>Nominal Refund:</strong> Rp {{ number_format((float) $dispute->refund_amount, 0, ',', '.') }}</p>
                    <p><strong>Catatan Admin:</strong> {{ $dispute->admin_notes }}</p>
                </div>
            @else
                <h2 class="font-bold text-base text-[#26211D] mb-4">Tetapkan Keputusan Moderasi BUMDes</h2>
                <form method="POST" action="{{ route('admin.disputes.resolve', $dispute) }}" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold mb-1">Jenis Resolusi</label>
                            <select name="resolution_type" x-model="resolution" required class="w-full rounded-xl border-[#E8DFD5] text-sm">
                                <option value="rejected">Tolak Komplain (Dana cair ke pengrajin)</option>
                                <option value="full_refund">Full Refund ke Pembeli (Pesanan dibatalkan)</option>
                                <option value="partial_refund">Partial Refund (Potong dana pengrajin)</option>
                                <option value="replacement">Kirim Barang Pengganti (Ulang produksi)</option>
                            </select>
                        </div>

                        <div x-show="resolution === 'partial_refund'" x-cloak>
                            <label class="block text-xs font-semibold mb-1">Nominal Partial Refund (Rp)</label>
                            <input type="number" name="refund_amount" min="1000" placeholder="Contoh: 50000" class="w-full rounded-xl border-[#E8DFD5] text-sm">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold mb-1">Catatan Keputusan Admin BUMDes</label>
                        <textarea name="admin_notes" rows="3" required placeholder="Jelaskan hasil perbandingan foto QC gudang & video unboxing..." class="w-full rounded-xl border-[#E8DFD5] text-sm"></textarea>
                    </div>

                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#B85032] hover:bg-[#963D24] text-white font-semibold text-sm">
                        Simpan Keputusan Komplain
                    </button>
                </form>
            @endif
        </div>
    </div>
</x-admin-layout>
