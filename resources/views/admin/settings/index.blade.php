<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-bold text-slate-900">Pengaturan</h1>
    </x-slot>

    <div class="mx-auto max-w-3xl px-4 py-8 sm:px-6">
        @if(session('status'))
            <p role="status" class="mb-4 rounded-xl bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('status') }}</p>
        @endif

        <form method="POST" action="{{ route('admin.settings.update') }}" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            @csrf
            @method('PUT')

            <label class="flex items-center justify-between gap-6" for="main_account_enabled">
                <span class="text-lg font-semibold text-slate-900">Main Account</span>
                <input type="hidden" name="main_account_enabled" value="0">
                <input id="main_account_enabled" name="main_account_enabled" type="checkbox" role="switch"
                       value="1" @checked(old('main_account_enabled', $mainAccountEnabled))
                       aria-describedby="main-account-description"
                       class="h-5 w-5 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
            </label>
            <p id="main-account-description" class="mt-2 text-sm text-slate-600">
                Saat nonaktif, anggota tim bekerja sebagai kontributor mandiri. Akses tim dan pengajuan dijeda.
                Pembayaran sub-akun yang belum dibayar ditahan selama jeda demi keamanan rekening.
            </p>
            <x-input-error class="mt-2" :messages="$errors->get('main_account_enabled')" />

            <button type="submit" class="mt-5 rounded-xl bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">
                Simpan Pengaturan
            </button>
        </form>
    </div>
</x-app-layout>
