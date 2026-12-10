<x-guest-layout>
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <div class="mb-6 text-center">
        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 mb-2">
            Commercial Track • Narrated Hands-On Collection
        </span>
        <h3 class="text-xl font-bold text-gray-900">Daftar Sebagai Business Owner</h3>
        <p class="text-xs text-gray-500 mt-1">Kelola lokasi usaha komersil &amp; tim kontributor perekam (Rp 80.000/jam approved).</p>
    </div>

    <form method="POST" action="{{ route('register.business-owner.store') }}" class="space-y-4">
        @csrf

        <div>
            <label for="name" class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Nama Lengkap Owner / PIC</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name" class="block w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition" placeholder="Contoh: Budi Santoso">
            <x-input-error :messages="$errors->get('name')" class="mt-1" />
        </div>

        <div>
            <label for="username" class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Username Akun</label>
            <div class="flex items-stretch rounded-xl shadow-sm">
                <input id="username" type="text" name="username" value="{{ old('username') }}" required autocomplete="username" class="block w-full px-3.5 py-2.5 border border-r-0 border-gray-200 rounded-l-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition" placeholder="contoh: kopisenja">
                <span class="inline-flex items-center px-4 bg-gray-50 border border-l-0 border-gray-200 rounded-r-xl text-gray-500 text-sm font-medium">
                    @kamerakitaid.site
                </span>
            </div>
            <x-input-error :messages="$errors->get('username')" class="mt-1" />
        </div>

        <div>
            <label for="referral_code" class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Kode Referral Mitra (Opsional)</label>
            <input id="referral_code" type="text" name="referral_code" value="{{ old('referral_code', $prefillRef ?? '') }}" class="block w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm uppercase focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition" placeholder="REF-XXXXXX (kosongkan jika daftar langsung)">
            <x-input-error :messages="$errors->get('referral_code')" class="mt-1" />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label for="password" class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Password</label>
                <input id="password" type="password" name="password" required autocomplete="new-password" class="block w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
                <x-input-error :messages="$errors->get('password')" class="mt-1" />
            </div>
            <div>
                <label for="password_confirmation" class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Konfirmasi Password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="block w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
            </div>
        </div>

        <button type="submit" class="w-full py-3 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold shadow-sm transition">
            Lanjut ke Onboarding Bisnis &rarr;
        </button>

        <div class="pt-3 border-t border-gray-100 flex items-center justify-between text-xs text-gray-500">
            <a href="{{ route('register') }}" class="hover:text-indigo-600 font-semibold">&larr; Daftar sebagai Kontributor</a>
            <a href="{{ route('login') }}" class="hover:text-indigo-600 font-semibold">Sudah punya akun? Login</a>
        </div>
    </form>
</x-guest-layout>
