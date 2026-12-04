<x-seller-layout title="Dashboard Lapak — KriyaDesa">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-[#26211D]">Ringkasan Lapak & Keuangan</h1>
                <p class="text-sm text-[#6E655F]">Dana bersih pengrajin (setelah komisi BUMDes 5%) dicairkan langsung oleh Bendahara BUMDes.</p>
            </div>
            <a href="{{ route('seller.products.create') }}" class="px-4 py-2.5 rounded-xl bg-[#B85032] hover:bg-[#963D24] text-white text-xs font-semibold">
                + Tambah Produk Gerabah
            </a>
        </div>

        <!-- KPI Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-[#E8DFD5] rounded-2xl p-4">
                <p class="text-xs text-[#6E655F]">Pesanan Perlu Diproses</p>
                <p class="text-2xl font-extrabold text-[#B85032] mt-1">{{ $waitingSellerCount + $inProductionCount }}</p>
                <p class="text-[11px] text-[#6E655F] mt-1">{{ $waitingSellerCount }} menunggu • {{ $inProductionCount }} diproduksi</p>
            </div>

            <div class="bg-white border border-[#E8DFD5] rounded-2xl p-4">
                <p class="text-xs text-[#6E655F]">Dana Ditahan (Escrow)</p>
                <p class="text-xl font-extrabold text-[#B45309] mt-1">Rp {{ number_format((float) $heldFunds, 0, ',', '.') }}</p>
                <p class="text-[11px] text-[#6E655F] mt-1">Cair setelah pembeli terima barang</p>
            </div>

            <div class="bg-white border border-[#E8DFD5] rounded-2xl p-4">
                <p class="text-xs text-[#6E655F]">Siap Dicairkan BUMDes</p>
                <p class="text-xl font-extrabold text-[#2E6F40] mt-1">Rp {{ number_format((float) $readyToPayoutFunds, 0, ',', '.') }}</p>
                <p class="text-[11px] text-[#6E655F] mt-1">Menunggu transfer Bendahara</p>
            </div>

            <div class="bg-white border border-[#E8DFD5] rounded-2xl p-4">
                <p class="text-xs text-[#6E655F]">Total Sudah Cair</p>
                <p class="text-xl font-extrabold text-[#26211D] mt-1">Rp {{ number_format((float) $paidOutFunds, 0, ',', '.') }}</p>
                <p class="text-[11px] text-[#6E655F] mt-1">Produk aktif: {{ $activeProducts }} / {{ $totalProducts }}</p>
            </div>
        </div>

        <!-- Recent Orders -->
        <div class="bg-white border border-[#E8DFD5] rounded-2xl p-5">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-bold text-base text-[#26211D]">Pesanan Masuk Terbaru</h2>
                <a href="{{ route('seller.orders.index') }}" class="text-xs font-semibold text-[#B85032] hover:underline">Lihat Semua</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-[#FAF7F2] text-[#6E655F]">
                        <tr>
                            <th class="px-3 py-2.5">No. Sub-Order</th>
                            <th class="px-3 py-2.5">Pembeli</th>
                            <th class="px-3 py-2.5">Hak Bersih Pengrajin</th>
                            <th class="px-3 py-2.5">Status Pesanan</th>
                            <th class="px-3 py-2.5">Status Dana</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E8DFD5]">
                        @forelse ($recentOrders as $order)
                            <tr>
                                <td class="px-3 py-2.5 font-semibold text-[#26211D]">{{ $order->sub_order_number }}</td>
                                <td class="px-3 py-2.5 text-[#6E655F]">{{ $order->parentOrder->buyer->name }}</td>
                                <td class="px-3 py-2.5 font-bold text-[#B85032]">Rp {{ number_format((float) $order->net_seller_amount, 0, ',', '.') }}</td>
                                <td class="px-3 py-2.5">{{ $order->status_label }}</td>
                                <td class="px-3 py-2.5">{{ $order->payout_status_label }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-3 py-6 text-center text-[#6E655F]">Belum ada pesanan masuk.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Payout History -->
        <div class="bg-white border border-[#E8DFD5] rounded-2xl p-5">
            <h2 class="font-bold text-base text-[#26211D] mb-4">Laporan Pencairan Dana dari BUMDes</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-[#FAF7F2] text-[#6E655F]">
                        <tr>
                            <th class="px-3 py-2.5">Sub-Order</th>
                            <th class="px-3 py-2.5">Subtotal Produk</th>
                            <th class="px-3 py-2.5">Potongan BUMDes ({{ $store->subOrders()->first()?->platform_fee_percent ?? '5.00' }}%)</th>
                            <th class="px-3 py-2.5">Dana Bersih</th>
                            <th class="px-3 py-2.5">Status & Bukti</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E8DFD5]">
                        @forelse ($payoutHistory as $p)
                            <tr>
                                <td class="px-3 py-2.5 font-semibold">{{ $p->sub_order_number }}</td>
                                <td class="px-3 py-2.5">Rp {{ number_format((float) $p->subtotal_product, 0, ',', '.') }}</td>
                                <td class="px-3 py-2.5 text-[#6E655F]">- Rp {{ number_format((float) $p->platform_fee_amount, 0, ',', '.') }}</td>
                                <td class="px-3 py-2.5 font-bold text-[#2E6F40]">Rp {{ number_format((float) $p->net_seller_amount, 0, ',', '.') }}</td>
                                <td class="px-3 py-2.5">
                                    @if ($p->payout_status === 'paid_out')
                                        <span class="px-2 py-0.5 rounded-full bg-[#EBF5EE] text-[#2E6F40] font-semibold">Cair ({{ $p->paid_out_at?->format('d/m/Y') }})</span>
                                        @if ($p->payout_proof_url)
                                            <a href="{{ asset($p->payout_proof_url) }}" target="_blank" class="ml-2 text-[#B85032] underline">Lihat Bukti</a>
                                        @endif
                                    @else
                                        <span class="px-2 py-0.5 rounded-full bg-[#FEF3C7] text-[#B45309] font-semibold">Siap Dicairkan</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-3 py-6 text-center text-[#6E655F]">Belum ada riwayat dana siap cair.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-seller-layout>
