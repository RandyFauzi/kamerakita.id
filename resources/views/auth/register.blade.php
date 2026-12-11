<x-guest-layout>
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <div class="mb-6 text-center">
        <h3 class="text-xl font-bold text-gray-900">{{ __('auth_view.register_title') }}</h3>
        <p class="text-xs text-gray-400 mt-1">{{ __('auth_view.register_subtitle') }}</p>
    </div>

    @if ($errors->any())
        <div class="mb-4 p-3.5 rounded-xl bg-red-50 border border-red-200 text-xs text-red-700">
            <div class="font-bold mb-1">Pendaftaran belum berhasil, periksa kembali:</div>
            <ul class="list-disc pl-4 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('register') }}" class="space-y-4" x-data="{ submitting: false }" @submit="submitting = true">
        @csrf

        <!-- Name -->
        <div>
            <label for="name" class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">{{ __('auth_view.name_label') }}</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name" class="block w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
            <x-input-error :messages="$errors->get('name')" class="mt-1" />
        </div>

        <!-- Username -->
        <div>
            <label for="username" class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">{{ __('auth_view.username_label') }}</label>
            <div class="flex items-stretch rounded-xl shadow-sm">
                <input id="username" type="text" name="username" value="{{ old('username') }}" required autocomplete="username" class="block w-full px-3.5 py-2.5 border border-r-0 border-gray-200 rounded-l-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition" placeholder="{{ __('auth_view.username_placeholder') }}">
                <span class="inline-flex items-center px-4 bg-gray-50 border border-l-0 border-gray-200 rounded-r-xl text-gray-500 text-sm font-medium">
                    @kamerakitaid.site
                </span>
            </div>
            <p id="username-hint" class="text-[10px] text-gray-400 mt-1.5 leading-tight">{{ __('auth_view.username_hint') }}</p>
            <p id="username-warning" class="text-[10px] text-red-500 font-bold mt-1.5 hidden animate-pulse">❌ Jangan ketik "@gmail.com" atau "@kamerakitaid.site". Cukup ketik nama depannya saja!</p>
            <x-input-error :messages="$errors->get('username')" class="mt-1" />
        </div>

        <script>
            document.getElementById('username').addEventListener('input', function() {
                const hint = document.getElementById('username-hint');
                const warning = document.getElementById('username-warning');
                if (this.value.includes('@')) {
                    hint.classList.add('hidden');
                    warning.classList.remove('hidden');
                    this.classList.add('border-red-500', 'focus:ring-red-500', 'focus:border-red-500');
                    this.classList.remove('border-gray-200', 'focus:ring-indigo-500', 'focus:border-indigo-500');
                } else {
                    warning.classList.add('hidden');
                    hint.classList.remove('hidden');
                    this.classList.remove('border-red-500', 'focus:ring-red-500', 'focus:border-red-500');
                    this.classList.add('border-gray-200', 'focus:ring-indigo-500', 'focus:border-indigo-500');
                }
            });
            setTimeout(() => document.getElementById('username').dispatchEvent(new Event('input')), 100);
        </script>

        <!-- Password -->
        <div>
            <label for="password" class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">{{ __('auth_view.password_label') }}</label>
            <input id="password" type="password" name="password" required autocomplete="new-password" class="block w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
            <x-input-error :messages="$errors->get('password')" class="mt-1" />
        </div>

        <!-- Confirm Password -->
        <div>
            <label for="password_confirmation" class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">{{ __('auth_view.confirm_password_label_full') }}</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="block w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition">
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1" />
        </div>

        <!-- Activation Code -->
        <div>
            <label for="activation_code" class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">{{ __('auth_view.activation_code_label') }}</label>
            <input id="activation_code" type="text" name="activation_code" value="{{ old('activation_code') }}" required class="block w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition placeholder-gray-300 font-mono" placeholder="{{ __('auth_view.activation_code_placeholder') }}">
            <x-input-error :messages="$errors->get('activation_code')" class="mt-1" />
        </div>

        <!-- Referral Code (Opsional) -->
        <div>
            <label for="referral_code" class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">
                Kode Referral
                <span class="normal-case font-normal text-gray-300 ml-1">{{ __('auth_view.referral_code_optional') }}</span>
            </label>
            <input id="referral_code" type="text" name="referral_code" value="{{ old('referral_code', request('ref')) }}" class="block w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition placeholder-gray-300 font-mono" placeholder="{{ __('auth_view.referral_code_placeholder') }}">
            <x-input-error :messages="$errors->get('referral_code')" class="mt-1" />
        </div>

        <div class="flex items-center justify-between pt-2">
            <a class="text-xs text-indigo-650 hover:underline font-semibold" href="{{ route('login') }}">
                {{ __('auth_view.already_registered') }}
            </a>

            <button type="submit" :disabled="submitting" :class="submitting ? 'opacity-60 cursor-not-allowed' : 'hover:bg-gray-800'" class="px-6 py-3 bg-gray-900 text-white font-bold text-xs uppercase tracking-widest rounded-xl transition shadow-sm">
                <span x-text="submitting ? 'Memproses...' : '{{ __('auth_view.register_button') }}'"></span>
            </button>
        </div>
    </form>
</x-guest-layout>
