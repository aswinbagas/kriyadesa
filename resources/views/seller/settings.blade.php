<x-seller-layout title="Pengaturan Lapak — KriyaDesa">
    <div class="bg-white border border-[#E8DFD5] rounded-2xl p-6 space-y-6">
        <div>
            <h1 class="text-xl font-bold text-[#26211D]">
                {{ $store ? 'Pengaturan Profil Lapak Pengrajin' : 'Pendaftaran Lapak Pengrajin Baru' }}
            </h1>
            <p class="text-xs text-[#6E655F] mt-0.5">Informasi bio sanggar dan rekening bank untuk pencairan dana langsung oleh BUMDes.</p>
        </div>

        <form method="POST" action="{{ route('seller.settings.update') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold mb-1">Nama Lapak / Sanggar</label>
                    <input type="text" name="name" value="{{ old('name', $store?->name) }}" required class="w-full rounded-xl border-[#E8DFD5] text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Alamat Dusun / RT RW</label>
                    <input type="text" name="hamlet_address" value="{{ old('hamlet_address', $store?->hamlet_address) }}" required class="w-full rounded-xl border-[#E8DFD5] text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold mb-1">Bio Singkat Pengrajin</label>
                    <textarea name="craftsman_bio" rows="3" class="w-full rounded-xl border-[#E8DFD5] text-sm">{{ old('craftsman_bio', $store?->craftsman_bio) }}</textarea>
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold mb-1">Logo Sanggar (Opsional)</label>
                    <input type="file" name="logo" accept="image/*" class="text-xs">
                </div>
            </div>

            <!-- Rekening Bank (Terkunci readonly bagi Operator BUMDes) -->
            <div class="p-4 rounded-2xl border {{ $isOperator ? 'bg-gray-50 border-gray-300' : 'bg-[#FAF7F2] border-[#E8DFD5]' }} space-y-3">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-bold uppercase text-[#26211D]">Rekening Bank Pencairan Dana</p>
                    @if ($isOperator)
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#FEF3C7] text-[#B45309]">
                            Terkunci (Read-Only bagi Operator)
                        </span>
                    @endif
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-medium mb-1">Nama Bank</label>
                        <input type="text" name="bank_name" value="{{ old('bank_name', $store?->bank_name) }}"
                               {{ $isOperator ? 'readonly' : '' }}
                               class="w-full rounded-xl border-[#E8DFD5] text-sm {{ $isOperator ? 'bg-gray-100 text-gray-500 cursor-not-allowed' : 'bg-white' }}">
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Nomor Rekening</label>
                        <input type="text" name="bank_account_number" value="{{ old('bank_account_number', $store?->bank_account_number) }}"
                               {{ $isOperator ? 'readonly' : '' }}
                               class="w-full rounded-xl border-[#E8DFD5] text-sm {{ $isOperator ? 'bg-gray-100 text-gray-500 cursor-not-allowed' : 'bg-white' }}">
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Atas Nama Pemilik Rekening</label>
                        <input type="text" name="bank_account_holder" value="{{ old('bank_account_holder', $store?->bank_account_holder) }}"
                               {{ $isOperator ? 'readonly' : '' }}
                               class="w-full rounded-xl border-[#E8DFD5] text-sm {{ $isOperator ? 'bg-gray-100 text-gray-500 cursor-not-allowed' : 'bg-white' }}">
                    </div>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#B85032] hover:bg-[#963D24] text-white font-semibold text-sm">
                    Simpan Pengaturan Lapak
                </button>
            </div>
        </form>
    </div>
</x-seller-layout>
