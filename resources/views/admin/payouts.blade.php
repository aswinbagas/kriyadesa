<x-admin-layout title="Pencairan Dana Pengrajin — KriyaDesa">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-[#26211D]">Pencairan Dana Pengrajin (Escrow Manual)</h1>
                <p class="text-sm text-[#6E655F]">Komisi BUMDes 5% hanya memotong harga produk. Ongkir & biaya peti kayu tetap di kas operasional BUMDes.</p>
            </div>

            <form method="GET" action="{{ route('admin.payouts.index') }}">
                <select name="payout_status" onchange="this.form.submit()" class="rounded-xl border-[#E8DFD5] text-xs font-medium">
                    <option value="ready_to_payout" {{ $statusFilter === 'ready_to_payout' ? 'selected' : '' }}>Siap Dicairkan</option>
                    <option value="held" {{ $statusFilter === 'held' ? 'selected' : '' }}>Masih Ditahan (Escrow)</option>
                    <option value="paid_out" {{ $statusFilter === 'paid_out' ? 'selected' : '' }}>Sudah Dicairkan</option>
                    <option value="refunded" {{ $statusFilter === 'refunded' ? 'selected' : '' }}>Dikembalikan (Refund)</option>
                    <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>Semua Status</option>
                </select>
            </form>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-[#E8DFD5] rounded-2xl p-4">
                <p class="text-xs text-[#6E655F]">Siap Dicairkan ke Lapak</p>
                <p class="text-xl font-extrabold text-[#B85032] mt-1">Rp {{ number_format((float) $summary['ready_amount'], 0, ',', '.') }}</p>
            </div>
            <div class="bg-white border border-[#E8DFD5] rounded-2xl p-4">
                <p class="text-xs text-[#6E655F]">Masih Ditahan (Escrow)</p>
                <p class="text-xl font-extrabold text-[#B45309] mt-1">Rp {{ number_format((float) $summary['held_amount'], 0, ',', '.') }}</p>
            </div>
            <div class="bg-white border border-[#E8DFD5] rounded-2xl p-4">
                <p class="text-xs text-[#6E655F]">Total Sudah Dicairkan</p>
                <p class="text-xl font-extrabold text-[#2E6F40] mt-1">Rp {{ number_format((float) $summary['paid_out_amount'], 0, ',', '.') }}</p>
            </div>
            <div class="bg-white border border-[#E8DFD5] rounded-2xl p-4">
                <p class="text-xs text-[#6E655F]">Komisi BUMDes (5%)</p>
                <p class="text-xl font-extrabold text-[#26211D] mt-1">Rp {{ number_format((float) $summary['bumdes_fee_total'], 0, ',', '.') }}</p>
            </div>
        </div>

        <div class="space-y-4">
            @forelse ($subOrders as $sub)
                <div class="bg-white border border-[#E8DFD5] rounded-2xl p-5 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[#E8DFD5]">
                        <div>
                            <p class="font-bold text-sm text-[#26211D]">{{ $sub->sub_order_number }} — {{ $sub->store->name }}</p>
                            <p class="text-xs text-[#6E655F]">
                                Rekening Tujuan: <strong>{{ $sub->store->bank_name ?? '-' }} {{ $sub->store->bank_account_number ?? '-' }}</strong>
                                (a.n. {{ $sub->store->bank_account_holder ?? $sub->store->owner->name }})
                            </p>
                        </div>
                        <span class="px-3 py-1 rounded-full text-xs font-semibold {{ $sub->payout_status === 'paid_out' ? 'bg-[#EBF5EE] text-[#2E6F40]' : ($sub->payout_status === 'ready_to_payout' ? 'bg-[#FEF3C7] text-[#B45309]' : 'bg-gray-100 text-gray-700') }}">
                            {{ $sub->payout_status_label }}
                        </span>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                        <div class="p-3 rounded-xl bg-[#FAF7F2]">
                            <p class="text-[#6E655F]">Subtotal Produk</p>
                            <p class="font-bold text-[#26211D]">Rp {{ number_format((float) $sub->subtotal_product, 0, ',', '.') }}</p>
                        </div>
                        <div class="p-3 rounded-xl bg-[#FAF7F2]">
                            <p class="text-[#6E655F]">Komisi BUMDes ({{ $sub->platform_fee_percent }}%)</p>
                            <p class="font-bold text-[#B85032]">Rp {{ number_format((float) $sub->platform_fee_amount, 0, ',', '.') }}</p>
                        </div>
                        <div class="p-3 rounded-xl bg-[#FAF7F2]">
                            <p class="text-[#6E655F]">Kas Ongkir + Peti BUMDes</p>
                            <p class="font-bold text-[#26211D]">Rp {{ number_format((float) $sub->shipping_cost + (float) $sub->wooden_crate_cost, 0, ',', '.') }}</p>
                        </div>
                        <div class="p-3 rounded-xl bg-[#EBF5EE]">
                            <p class="text-[#2E6F40]">Wajib Transfer ke Pengrajin</p>
                            <p class="font-extrabold text-sm text-[#2E6F40]">Rp {{ number_format((float) $sub->net_seller_amount, 0, ',', '.') }}</p>
                        </div>
                    </div>

                    @if ($sub->payout_status === 'ready_to_payout')
                        <form method="POST" action="{{ route('admin.payouts.process', $sub) }}" enctype="multipart/form-data" class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-3 border-t border-[#E8DFD5]">
                            @csrf
                            <div class="text-xs">
                                <label class="block font-semibold text-[#26211D] mb-1">Unggah Bukti Transfer / Kwitansi Tunai BUMDes</label>
                                <input type="file" name="payout_proof" accept=".jpg,.jpeg,.png,.pdf" required class="text-xs">
                            </div>
                            <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#2E6F40] hover:bg-[#245732] text-white text-xs font-semibold shrink-0">
                                Tandai Sudah Dicairkan (Paid Out)
                            </button>
                        </form>
                    @elseif ($sub->payout_status === 'paid_out')
                        <div class="text-xs text-[#2E6F40] flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-[#E8DFD5]">
                            <span>Dicairkan pada {{ $sub->paid_out_at?->format('d M Y H:i') }} oleh {{ $sub->paidOutBy?->name ?? 'Admin' }}</span>
                            @if ($sub->payout_proof_url)
                                <a href="{{ asset($sub->payout_proof_url) }}" target="_blank" class="font-semibold text-[#B85032] underline">Lihat Bukti Transfer</a>
                            @endif
                        </div>
                    @elseif ($sub->payout_status === 'refunded' && $sub->cancellation_reason)
                        <div class="text-xs text-red-700 pt-2 border-t border-[#E8DFD5]">
                            <strong>Alasan Dibatalkan / Refund:</strong> {{ $sub->cancellation_reason }}
                        </div>
                    @endif
                </div>
            @empty
                <div class="bg-white border border-[#E8DFD5] rounded-2xl p-10 text-center text-sm text-[#6E655F]">
                    Tidak ada transaksi untuk filter pencairan ini.
                </div>
            @endforelse
        </div>

        {{ $subOrders->links() }}
    </div>
</x-admin-layout>
