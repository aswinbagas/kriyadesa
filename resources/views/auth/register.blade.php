<x-guest-layout>
    <h1 class="text-xl font-bold text-[#26211D] mb-1">Daftar Akun KriyaDesa</h1>
    <p class="text-xs text-[#6E655F] mb-5">Bergabung sebagai pembeli gerabah atau mitra pengrajin desa.</p>

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        <div>
            <label for="name" class="block text-sm font-medium text-[#26211D] mb-1">Nama Lengkap</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name"
                class="w-full rounded-xl border-[#E8DFD5] focus:border-[#B85032] focus:ring-[#B85032] text-sm">
            <x-input-error :messages="$errors->get('name')" class="mt-1" />
        </div>

        <div>
            <label for="email" class="block text-sm font-medium text-[#26211D] mb-1">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username"
                class="w-full rounded-xl border-[#E8DFD5] focus:border-[#B85032] focus:ring-[#B85032] text-sm">
            <x-input-error :messages="$errors->get('email')" class="mt-1" />
        </div>

        <div>
            <label for="phone" class="block text-sm font-medium text-[#26211D] mb-1">Nomor HP / WhatsApp</label>
            <input id="phone" type="text" name="phone" value="{{ old('phone') }}" placeholder="081234567890" required
                class="w-full rounded-xl border-[#E8DFD5] focus:border-[#B85032] focus:ring-[#B85032] text-sm">
            <x-input-error :messages="$errors->get('phone')" class="mt-1" />
        </div>

        <div>
            <label class="block text-sm font-medium text-[#26211D] mb-1">Jenis Akun</label>
            <div class="grid grid-cols-2 gap-2">
                <label class="flex items-center gap-2 p-2.5 rounded-xl border border-[#E8DFD5] cursor-pointer text-sm">
                    <input type="radio" name="role" value="buyer" {{ old('role', 'buyer') === 'buyer' ? 'checked' : '' }} class="text-[#B85032] focus:ring-[#B85032]">
                    <span>Pembeli</span>
                </label>
                <label class="flex items-center gap-2 p-2.5 rounded-xl border border-[#E8DFD5] cursor-pointer text-sm">
                    <input type="radio" name="role" value="seller" {{ old('role') === 'seller' ? 'checked' : '' }} class="text-[#B85032] focus:ring-[#B85032]">
                    <span>Pengrajin Desa</span>
                </label>
            </div>
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-[#26211D] mb-1">Kata Sandi</label>
            <input id="password" type="password" name="password" required autocomplete="new-password"
                class="w-full rounded-xl border-[#E8DFD5] focus:border-[#B85032] focus:ring-[#B85032] text-sm">
            <x-input-error :messages="$errors->get('password')" class="mt-1" />
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-[#26211D] mb-1">Konfirmasi Kata Sandi</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                class="w-full rounded-xl border-[#E8DFD5] focus:border-[#B85032] focus:ring-[#B85032] text-sm">
        </div>

        <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-[#B85032] hover:bg-[#963D24] text-white font-semibold text-sm transition">
            Daftar Sekarang
        </button>

        <p class="text-center text-xs text-[#6E655F]">
            Sudah punya akun? <a href="{{ route('login') }}" class="text-[#B85032] font-semibold">Masuk di sini</a>
        </p>
    </form>
</x-guest-layout>
