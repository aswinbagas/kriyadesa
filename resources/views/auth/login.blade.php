<x-guest-layout>
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <h1 class="text-xl font-bold text-[#26211D] mb-1">Masuk ke KriyaDesa</h1>
    <p class="text-xs text-[#6E655F] mb-5">Gunakan akun pembeli, pengrajin, staf gudang, atau admin BUMDes.</p>

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-[#26211D] mb-1">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                class="w-full rounded-xl border-[#E8DFD5] focus:border-[#B85032] focus:ring-[#B85032] text-sm">
            <x-input-error :messages="$errors->get('email')" class="mt-1" />
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-[#26211D] mb-1">Kata Sandi</label>
            <input id="password" type="password" name="password" required autocomplete="current-password"
                class="w-full rounded-xl border-[#E8DFD5] focus:border-[#B85032] focus:ring-[#B85032] text-sm">
            <x-input-error :messages="$errors->get('password')" class="mt-1" />
        </div>

        <div class="flex items-center justify-between text-sm">
            <label for="remember_me" class="inline-flex items-center gap-2 text-[#6E655F]">
                <input id="remember_me" type="checkbox" name="remember" class="rounded border-[#E8DFD5] text-[#B85032] focus:ring-[#B85032]">
                <span>Ingat saya</span>
            </label>
            <a href="{{ route('register') }}" class="text-[#B85032] hover:text-[#963D24] font-medium">Daftar Akun</a>
        </div>

        <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-[#B85032] hover:bg-[#963D24] text-white font-semibold text-sm transition">
            Masuk
        </button>
    </form>

    @if (app()->environment('local'))
        <div class="mt-6 pt-4 border-t border-[#E8DFD5] text-xs text-[#6E655F]">
            <p class="font-semibold text-[#26211D] mb-1.5">Akun Demo Presentasi (password: <code class="px-1 py-0.5 bg-[#FAF7F2] rounded">password</code>):</p>
            <ul class="space-y-1">
                <li><strong>Pembeli:</strong> pembeli@kriyadesa.test</li>
                <li><strong>Pengrajin 1:</strong> budi@kriyadesa.test (Lapak Pak Budi)</li>
                <li><strong>Pengrajin 2:</strong> melati@kriyadesa.test (Sanggar Melati)</li>
                <li><strong>Staf Gudang + Operator:</strong> gudang@kriyadesa.test</li>
                <li><strong>Admin BUMDes:</strong> admin@kriyadesa.test</li>
            </ul>
        </div>
    @endif
</x-guest-layout>
