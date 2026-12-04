<x-admin-layout title="Kelola Lapak & Operator — KriyaDesa">
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-[#26211D]">Verifikasi Lapak & Penugasan Operator Pendamping</h1>
            <p class="text-sm text-[#6E655F]">Aktifkan lapak pengrajin baru dan tugaskan staf BUMDes untuk membantu mengelola lapak pengrajin senior.</p>
        </div>

        <div class="space-y-5">
            @foreach ($stores as $store)
                <div class="bg-white border border-[#E8DFD5] rounded-2xl p-5 space-y-4">
                    <div class="flex flex-wrap items-start justify-between gap-4 pb-4 border-b border-[#E8DFD5]">
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="font-bold text-base text-[#26211D]">{{ $store->name }}</h2>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold uppercase {{ $store->status === 'active' ? 'bg-[#EBF5EE] text-[#2E6F40]' : ($store->status === 'pending' ? 'bg-[#FEF3C7] text-[#B45309]' : 'bg-red-100 text-red-700') }}">
                                    {{ $store->status }}
                                </span>
                            </div>
                            <p class="text-xs text-[#6E655F] mt-0.5">
                                Pemilik: <strong>{{ $store->owner->name }}</strong> ({{ $store->owner->email }}) • {{ $store->hamlet_address }}
                            </p>
                            <p class="text-xs text-[#6E655F]">
                                Bank: {{ $store->bank_name ?? '-' }} {{ $store->bank_account_number ?? '-' }} ({{ $store->bank_account_holder ?? '-' }}) •
                                {{ $store->products_count }} produk • {{ $store->sub_orders_count }} transaksi
                            </p>
                        </div>

                        <form method="POST" action="{{ route('admin.stores.status', $store) }}" class="flex items-center gap-2">
                            @csrf
                            @method('PATCH')
                            <select name="status" class="rounded-xl border-[#E8DFD5] text-xs font-medium">
                                <option value="pending" {{ $store->status === 'pending' ? 'selected' : '' }}>Pending</option>
                                <option value="active" {{ $store->status === 'active' ? 'selected' : '' }}>Active</option>
                                <option value="suspended" {{ $store->status === 'suspended' ? 'selected' : '' }}>Suspended</option>
                            </select>
                            <button type="submit" class="px-3.5 py-2 rounded-xl bg-[#26211D] text-white text-xs font-semibold">
                                Update Status
                            </button>
                        </form>
                    </div>

                    <!-- Co-Managed Operators -->
                    <div class="space-y-3">
                        <p class="text-xs font-bold uppercase text-[#6E655F]">Operator Pendamping BUMDes</p>

                        @if ($store->operators->isNotEmpty())
                            <div class="flex flex-wrap gap-2">
                                @foreach ($store->operators as $op)
                                    <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-[#FAF7F2] border border-[#E8DFD5] text-xs">
                                        <span class="font-semibold text-[#26211D]">{{ $op->operator->name }}</span>
                                        <span class="text-[#6E655F]">({{ $op->operator->role }})</span>
                                        <form method="POST" action="{{ route('admin.stores.operators.remove', [$store, $op]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 font-bold hover:underline">&times;</button>
                                        </form>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-xs text-[#6E655F]">Belum ada operator pendamping ditugaskan.</p>
                        @endif

                        <form method="POST" action="{{ route('admin.stores.operators.assign', $store) }}" class="flex flex-wrap items-center gap-3 pt-2">
                            @csrf
                            <select name="operator_user_id" required class="rounded-xl border-[#E8DFD5] text-xs">
                                <option value="">-- Pilih Staf BUMDes / Gudang --</option>
                                @foreach ($eligibleOperators as $opUser)
                                    <option value="{{ $opUser->id }}">{{ $opUser->name }} ({{ $opUser->role }})</option>
                                @endforeach
                            </select>
                            <label class="inline-flex items-center gap-1.5 text-xs">
                                <input type="checkbox" name="can_manage_products" value="1" checked class="rounded text-[#B85032]">
                                <span>Kelola Produk</span>
                            </label>
                            <label class="inline-flex items-center gap-1.5 text-xs">
                                <input type="checkbox" name="can_manage_orders" value="1" checked class="rounded text-[#B85032]">
                                <span>Kelola Pesanan</span>
                            </label>
                            <button type="submit" class="px-3.5 py-2 rounded-xl bg-[#B85032] hover:bg-[#963D24] text-white text-xs font-semibold">
                                + Tugaskan Operator
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-admin-layout>
