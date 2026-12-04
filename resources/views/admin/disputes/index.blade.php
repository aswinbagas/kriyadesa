<x-admin-layout title="Moderasi Komplain — KriyaDesa">
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-[#26211D]">Moderasi Komplain Barang Pecah</h1>
            <p class="text-sm text-[#6E655F]">Bandingkan bukti foto QC Gudang BUMDes dengan video unboxing pembeli sebelum mengambil keputusan dana escrow.</p>
        </div>

        <div class="bg-white border border-[#E8DFD5] rounded-2xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-[#FAF7F2] text-[#6E655F]">
                        <tr>
                            <th class="px-4 py-3">Sub-Order & Lapak</th>
                            <th class="px-4 py-3">Pembeli</th>
                            <th class="px-4 py-3">Alasan Komplain</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E8DFD5]">
                        @forelse ($disputes as $dispute)
                            <tr>
                                <td class="px-4 py-3">
                                    <p class="font-bold text-[#26211D]">{{ $dispute->subOrder->sub_order_number }}</p>
                                    <p class="text-[#6E655F]">{{ $dispute->subOrder->store->name }}</p>
                                </td>
                                <td class="px-4 py-3">{{ $dispute->buyer->name }}</td>
                                <td class="px-4 py-3 max-w-xs truncate">{{ $dispute->reason }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2.5 py-0.5 rounded-full font-semibold uppercase {{ $dispute->status === 'resolved' ? 'bg-[#EBF5EE] text-[#2E6F40]' : 'bg-red-100 text-red-700' }}">
                                        {{ $dispute->status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('admin.disputes.show', $dispute) }}" class="px-3.5 py-1.5 rounded-xl bg-[#B85032] text-white font-semibold">
                                        Periksa Bukti
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-[#6E655F]">Belum ada pengajuan komplain barang pecah.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{ $disputes->links() }}
    </div>
</x-admin-layout>
