<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-bold text-2xl text-gray-800 leading-tight">
                Edit Anggota: {{ $partner->full_name }} ({{ $partner->mitra_id }})
            </h2>
            <a href="{{ route('partners.index') }}" class="inline-flex items-center px-4 py-2 bg-gray-150 border border-gray-200 rounded-xl font-semibold text-xs text-gray-700 uppercase hover:bg-gray-200 transition">
                Kembali
            </a>
        </div>
    </x-slot>

    <div class="py-8" x-data="{ role: '{{ $partner->partner_role }}', activeMenu: 'identitas' }">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8">
            @if(session('error'))
                <div class="mb-6 p-4 text-sm text-red-800 rounded-xl bg-red-50 border border-red-200 flex items-start gap-3 shadow-sm" role="alert">
                    <svg class="w-5 h-5 text-red-500 mt-0.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                    </svg>
                    <span class="font-medium leading-relaxed">{{ session('error') }}</span>
                </div>
            @endif
            
            @if($errors->any())
                <div class="mb-6 p-4 text-sm text-red-800 rounded-xl bg-red-50 border border-red-200 shadow-sm" role="alert">
                    <p class="font-bold mb-1">Gagal menyimpan perubahan. Periksa input berikut:</p>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="flex flex-col lg:flex-row gap-6">
                
                <!-- Kiri: Info Profil (Desktop: Sticky Sidebar) -->
                <div class="lg:w-1/3 space-y-6 lg:sticky lg:top-6 lg:self-start">
                    <div class="bg-white rounded-[32px] shadow-sm border border-gray-150 p-6 flex flex-col items-center relative overflow-hidden">
                        <!-- Avatar Foto -->
                        <div class="relative w-24 h-24 mb-4 flex items-center justify-center">
                            @if($partner->is_vip)
                                <img src="{{ asset('images/Assest/Border.webp') }}" class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 pointer-events-none z-20" style="width: 140px; height: 140px; max-width: none;" alt="VIP Border">
                            @endif
                            <div class="w-full h-full rounded-full overflow-hidden border-[3px] border-white shadow-lg flex items-center justify-center relative z-10 {{ $partner->is_vip ? 'bg-gray-900' : 'bg-gray-50' }}">
                                @if($partner->user && $partner->user->avatar)
                                    <img src="{{ Storage::url($partner->user->avatar) }}" class="w-full h-full object-cover">
                                @elseif($partner->is_vip)
                                    <svg class="w-16 h-16 text-gray-500 mt-4" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M24 20.993V24H0v-2.996A14.977 14.977 0 0112.004 15c4.904 0 9.26 2.354 11.996 5.993zM16.002 8.999a4 4 0 11-8 0 4 4 0 018 0z" />
                                    </svg>
                                @else
                                    <svg class="w-12 h-12 text-gray-300" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M24 20.993V24H0v-2.996A14.977 14.977 0 0112.004 15c4.904 0 9.26 2.354 11.996 5.993zM16.002 8.999a4 4 0 11-8 0 4 4 0 018 0z" />
                                    </svg>
                                @endif
                            </div>
                        </div>
                        
                        <!-- Nama & Kontak -->
                        <h2 class="text-[20px] font-bold text-gray-900 mb-1 text-center relative z-10">{{ $partner->full_name }}</h2>
                        <p class="text-[11px] text-gray-500 mb-4 font-medium text-center relative z-10">{{ $partner->email ?? $partner->user?->email }} | {{ $partner->whatsapp_number }}</p>
                        
                        <!-- Badge Status -->
                        <div class="flex items-center gap-1.5 text-blue-600 bg-blue-50 px-3 py-1.5 rounded-full border border-blue-100 relative z-10">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                            </svg>
                            <span class="text-[10px] font-bold tracking-wide uppercase" x-text="role"></span>
                        </div>
                    </div>
                </div>

                <!-- Kanan: Form Pengaturan (Desktop: Main Content) -->
                <div class="lg:w-2/3">
                    <div class="bg-white rounded-[32px] shadow-sm border border-gray-150 p-4 sm:p-6 lg:p-8">
                        <h3 class="text-lg font-bold text-gray-900 mb-6 hidden lg:block">Edit Data Anggota</h3>
                        
                        <form
                            x-data="{ isSubmitting: false }"
                            @submit="if (isSubmitting) { $event.preventDefault(); return; } isSubmitting = true;"
                            action="{{ route('partners.update', $partner) }}"
                            method="POST"
                            novalidate
                        >
                            @csrf
                            @method('PUT')
                            
                            <div class="flex flex-col gap-4">
                                
                                <!-- Accordion 1: Informasi Identitas -->
                                <div class="border border-gray-150 rounded-2xl shadow-[0_2px_10px_-4px_rgba(0,0,0,0.02)] bg-white transition-colors duration-200" :class="{'ring-2 ring-blue-100 border-blue-200': activeMenu === 'identitas'}">
                                    <div @click="activeMenu = activeMenu === 'identitas' ? null : 'identitas'" class="px-4 py-4 lg:py-5 flex items-center justify-between cursor-pointer group hover:bg-gray-50 transition-colors">
                                        <div class="flex items-center gap-4">
                                            <div class="w-10 h-10 lg:w-12 lg:h-12 rounded-full bg-blue-50 flex items-center justify-center text-blue-600 group-hover:scale-110 transition-transform">
                                                <svg width="18" height="18" class="lg:w-5 lg:h-5" viewBox="0 0 24 24" fill="currentColor">
                                                    <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                                                </svg>
                                            </div>
                                            <div>
                                                <h4 class="text-[13px] lg:text-[14px] font-bold text-gray-800 mb-0.5">Identitas & Kontak</h4>
                                                <p class="text-[11px] lg:text-xs text-gray-400 font-medium">Data profil utama dan kontak anggota.</p>
                                            </div>
                                        </div>
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="transition-transform duration-300" :class="{'rotate-90': activeMenu === 'identitas'}">
                                            <polyline points="9 18 15 12 9 6"></polyline>
                                        </svg>
                                    </div>
                                    
                                    <div x-show="activeMenu === 'identitas'" class="px-5 lg:px-8 pb-6 lg:pb-8 pt-2 border-t border-gray-100 bg-gray-50/30 rounded-b-2xl">
                                        <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-6">
                                            <!-- Peran -->
                                            <div>
                                                <label for="partner_role" class="block text-sm font-semibold text-gray-700 mb-1">Peran Kemitraan <span class="text-red-500">*</span></label>
                                                <select name="partner_role" id="partner_role" x-model="role" required class="block w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                                    <option value="worker" {{ $partner->partner_role === 'worker' ? 'selected' : '' }}>Worker (Perekam Video)</option>
                                                    <option value="mitra" {{ $partner->partner_role === 'mitra' ? 'selected' : '' }}>Vendor / Mitra</option>
                                                    <option value="business_owner" {{ $partner->partner_role === 'business_owner' ? 'selected' : '' }}>Business Owner (Commercial)</option>
                                                    @if(app(\App\Services\MainAccountMode::class)->enabled() || $partner->partner_role === 'main_account')
                                                        <option value="main_account" {{ $partner->partner_role === 'main_account' ? 'selected' : '' }}>Main Account (Akun Induk Multi-Kontributor)</option>
                                                    @endif
                                                    <option value="rekruter" {{ $partner->partner_role === 'rekruter' ? 'selected' : '' }}>Rekruter (Perekrut Worker)</option>
                                                </select>
                                                @error('partner_role') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                                            </div>

                                            <!-- ID Vendor -->
                                            <div>
                                                <label class="block text-sm font-semibold text-gray-700 mb-1">ID Vendor (Tidak dapat diubah)</label>
                                                <input type="text" value="{{ $partner->mitra_id }}" readonly class="block w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm bg-gray-50 text-gray-400 font-semibold focus:outline-none">
                                            </div>


                                            <!-- NIK -->
                                            <div>
                                                <label for="nik" class="block text-sm font-semibold text-gray-700 mb-1">NIK (Nomor Induk Kependudukan)</label>
                                                <input type="text" name="nik" id="nik" value="{{ old('nik', $partner->nik) }}" placeholder="Contoh: 327301XXXXXXXXXX" class="block w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                                @error('nik') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                                            </div>

                                            <!-- Nama Lengkap -->
                                            <div>
                                                <label for="full_name" class="block text-sm font-semibold text-gray-700 mb-1">Nama Lengkap <span class="text-red-500">*</span></label>
                                                <input type="text" name="full_name" id="full_name" value="{{ old('full_name', $partner->full_name) }}" required placeholder="Sesuai KTP" class="block w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                                @error('full_name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                                            </div>

                                            <!-- Tanggal Daftar (Opsional) -->
                                            <div>
                                                <label for="registration_date" class="block text-sm font-semibold text-gray-700 mb-1">Tanggal Daftar</label>
                                                <input type="date" name="registration_date" id="registration_date" value="{{ old('registration_date', $partner->registration_date ? $partner->registration_date->format('Y-m-d') : '') }}" class="block w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-gray-700">
                                                @error('registration_date') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                                            </div>

                                            <!-- WhatsApp -->
                                            <div>
                                                <label for="whatsapp_number" class="block text-sm font-semibold text-gray-700 mb-1">No. WhatsApp <span class="text-red-500">*</span></label>
                                                <input type="text" name="whatsapp_number" id="whatsapp_number" value="{{ old('whatsapp_number', $partner->whatsapp_number) }}" required placeholder="Contoh: 6281234567890" class="block w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                                @error('whatsapp_number') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                                            </div>

                                            <!-- Email Login -->
                                            <div>
                                                <label for="email" class="block text-sm font-semibold text-gray-700 mb-1">Email Login <span class="text-red-500">*</span></label>
                                                <input type="email" name="email" id="email" value="{{ old('email', $partner->email ?? $partner->user?->email) }}" required placeholder="Contoh: worker@kamerakita.id" class="block w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                                @error('email') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                                            </div>

                                            <!-- Password -->
                                            <div>
                                                <label for="password" class="block text-sm font-semibold text-gray-700 mb-1">
                                                    {{ $partner->user_id ? 'Password Baru' : 'Password Login' }}
                                                    @unless($partner->user_id)<span class="text-red-500">*</span>@endunless
                                                </label>
                                                <input type="password" name="password" id="password" {{ $partner->user_id ? '' : 'required' }} class="block w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                                <p class="text-[10px] text-gray-400 mt-1">{{ $partner->user_id ? 'Kosongkan jika tidak mengganti password.' : 'Wajib diisi untuk akun login.' }}</p>
                                                @error('password') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                                            </div>

                                            <!-- Password Confirmation -->
                                            <div>
                                                <label for="password_confirmation" class="block text-sm font-semibold text-gray-700 mb-1">
                                                    Konfirmasi Password
                                                    @unless($partner->user_id)<span class="text-red-500">*</span>@endunless
                                                </label>
                                                <input type="password" name="password_confirmation" id="password_confirmation" {{ $partner->user_id ? '' : 'required' }} class="block w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                            </div>
                                            
                                            <!-- Alamat Lengkap -->
                                            <div class="md:col-span-2">
                                                <label for="full_address" class="block text-sm font-semibold text-gray-700 mb-1">Alamat Lengkap</label>
                                                <textarea name="full_address" id="full_address" rows="2" placeholder="Jalan, RT/RW, Kecamatan, Kota, Kode Pos" class="block w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">{{ old('full_address', $partner->full_address) }}</textarea>
                                                @error('full_address') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Accordion 2: Informasi Finansial -->
                                <div class="border border-gray-150 rounded-2xl shadow-[0_2px_10px_-4px_rgba(0,0,0,0.02)] bg-white transition-colors duration-200" :class="{'ring-2 ring-emerald-100 border-emerald-200': activeMenu === 'finansial'}">
                                    <div @click="activeMenu = activeMenu === 'finansial' ? null : 'finansial'" class="px-4 py-4 lg:py-5 flex items-center justify-between cursor-pointer group hover:bg-gray-50 transition-colors">
                                        <div class="flex items-center gap-4">
                                            <div class="w-10 h-10 lg:w-12 lg:h-12 rounded-full bg-emerald-50 flex items-center justify-center text-emerald-600 group-hover:scale-110 transition-transform">
                                                <svg width="18" height="18" class="lg:w-5 lg:h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                                                    <line x1="2" y1="10" x2="22" y2="10"></line>
                                                </svg>
                                            </div>
                                            <div>
                                                <h4 class="text-[13px] lg:text-[14px] font-bold text-gray-800 mb-0.5">Informasi Finansial</h4>
                                                <p class="text-[11px] lg:text-xs text-gray-400 font-medium">Detail perbankan untuk pencairan payroll.</p>
                                            </div>
                                        </div>
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="transition-transform duration-300" :class="{'rotate-90': activeMenu === 'finansial'}">
                                            <polyline points="9 18 15 12 9 6"></polyline>
                                        </svg>
                                    </div>
                                    
                                    <div x-show="activeMenu === 'finansial'" class="px-5 lg:px-8 pb-6 lg:pb-8 pt-2 border-t border-gray-100 bg-gray-50/30 rounded-b-2xl">
                                        <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-6">
                                            <!-- Nama Bank -->
                                            <div>
                                                <label for="bank_name" class="block text-sm font-semibold text-gray-700 mb-1">Nama Bank</label>
                                                <input type="text" name="bank_name" id="bank_name" value="{{ old('bank_name', $partner->bank_name) }}" placeholder="Contoh: BCA, Mandiri, BRI" class="block w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                                @error('bank_name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                                            </div>

                                            <!-- Nomor Rekening -->
                                            <div>
                                                <label for="bank_account_number" class="block text-sm font-semibold text-gray-700 mb-1">Nomor Rekening</label>
                                                <input type="text" name="bank_account_number" id="bank_account_number" value="{{ old('bank_account_number', $partner->bank_account_number ) }}" placeholder="Contoh: 7012345678" class="block w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                                @error('bank_account_number') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                                            </div>

                                            <!-- Nama Pemilik Rekening -->
                                            <div class="md:col-span-2">
                                                <label for="bank_account_owner" class="block text-sm font-semibold text-gray-700 mb-1">Nama Pemilik Rekening</label>
                                                <input type="text" name="bank_account_owner" id="bank_account_owner" value="{{ old('bank_account_owner', $partner->bank_account_owner ) }}" placeholder="Contoh: Randy Fauzi" class="block w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                                @error('bank_account_owner') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Accordion 3: Operasional & Status -->
                                <div class="border border-gray-150 rounded-2xl shadow-[0_2px_10px_-4px_rgba(0,0,0,0.02)] bg-white transition-colors duration-200" :class="{'ring-2 ring-purple-100 border-purple-200': activeMenu === 'operasional'}">
                                    <div @click="activeMenu = activeMenu === 'operasional' ? null : 'operasional'" class="px-4 py-4 lg:py-5 flex items-center justify-between cursor-pointer group hover:bg-gray-50 transition-colors">
                                        <div class="flex items-center gap-4">
                                            <div class="w-10 h-10 lg:w-12 lg:h-12 rounded-full bg-purple-50 flex items-center justify-center text-purple-600 group-hover:scale-110 transition-transform">
                                                <svg width="18" height="18" class="lg:w-5 lg:h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <circle cx="12" cy="12" r="3"></circle>
                                                    <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                                                </svg>
                                            </div>
                                            <div>
                                                <h4 class="text-[13px] lg:text-[14px] font-bold text-gray-800 mb-0.5">Operasional & Status</h4>
                                                <p class="text-[11px] lg:text-xs text-gray-400 font-medium">Relasi mitra, rate, dan status akun.</p>
                                            </div>
                                        </div>
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="transition-transform duration-300" :class="{'rotate-90': activeMenu === 'operasional'}">
                                            <polyline points="9 18 15 12 9 6"></polyline>
                                        </svg>
                                    </div>
                                    
                                    <div x-show="activeMenu === 'operasional'" class="px-5 lg:px-8 pb-6 lg:pb-8 pt-2 border-t border-gray-100 bg-gray-50/30 rounded-b-2xl">
                                        <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-6">
                                            <!-- Pilih Mitra Atasan (Shown only if role is worker) -->
                                            <div x-show="role === 'worker'">
                                                <label for="mitra_parent_id" class="block text-sm font-semibold text-gray-700 mb-1">Pilih Vendor Atasan</label>
                                                <select name="mitra_parent_id" id="mitra_parent_id" class="block w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                                    <option value="">Pilih Atasan (Opsional)...</option>
                                                    @foreach($mitraList as $mitra)
                                                        <option value="{{ $mitra->id }}" {{ old('mitra_parent_id', $partner->mitra_parent_id) == $mitra->id ? 'selected' : '' }}>
                                                            {{ $mitra->full_name }} ({{ $mitra->roleLabel() }} - {{ $mitra->mitra_id }})
                                                        </option>
                                                    @endforeach
                                                </select>
                                                @error('mitra_parent_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                                            </div>

                                            <!-- Tipe Smartphone -->
                                            <div>
                                                <label for="smartphone_type" class="block text-sm font-semibold text-gray-700 mb-1">Tipe Smartphone</label>
                                                <input type="text" name="smartphone_type" id="smartphone_type" value="{{ old('smartphone_type', $partner->smartphone_type) }}" placeholder="Contoh: iPhone 15 Pro, Samsung S24" class="block w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                                @error('smartphone_type') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                                            </div>

                                            <!-- Headstrap -->
                                            <div>
                                                <label for="has_headstrap" class="block text-sm font-semibold text-gray-700 mb-1">Memiliki Headstrap <span class="text-red-500">*</span></label>
                                                <select name="has_headstrap" id="has_headstrap" required class="block w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                                    <option value="0" {{ old('has_headstrap', $partner->has_headstrap ? '1' : '0') === '0' ? 'selected' : '' }}>Belum</option>
                                                    <option value="1" {{ old('has_headstrap', $partner->has_headstrap ? '1' : '0') === '1' ? 'selected' : '' }}>Sudah</option>
                                                </select>
                                                @error('has_headstrap') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                                            </div>

                                            <!-- Rate Pendapatan per Jam -->
                                            <div>
                                                <label for="base_hourly_rate" class="block text-sm font-semibold text-gray-700 mb-1">Rate per Jam (Rupiah) <span class="text-red-500">*</span></label>
                                                <input type="number" step="1000" min="0" name="base_hourly_rate" id="base_hourly_rate" value="{{ old('base_hourly_rate', $partner->base_hourly_rate) }}" required class="block w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                                @error('base_hourly_rate') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                                            </div>

                                            <!-- Status -->
                                            <div>
                                                <label for="status" class="block text-sm font-semibold text-gray-700 mb-1">Status Kemitraan <span class="text-red-500">*</span></label>
                                                <select name="status" id="status" required class="block w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                                    <option value="active" {{ old('status', $partner->status) == 'active' ? 'selected' : '' }}>Active</option>
                                                    <option value="inactive" {{ old('status', $partner->status) == 'inactive' ? 'selected' : '' }}>Inactive</option>
                                                    <option value="suspended" {{ old('status', $partner->status) == 'suspended' ? 'selected' : '' }}>Suspended</option>
                                                </select>
                                                <p class="text-[10px] text-gray-400 mt-1">Inactive otomatis jika tidak ada laporan 2 hari. Suspended manual admin.</p>
                                                @error('status') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                                            </div>

                                            <!-- Kelompok / Grup -->
                                            <div>
                                                <label for="group_name" class="block text-sm font-semibold text-gray-700 mb-1">Kelompok / Grup</label>
                                                <select name="group_name" id="group_name" class="block w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-white">
                                                    <option value="" {{ is_null($partner->group_name) ? 'selected' : '' }}>-- Tanpa Grup --</option>
                                                    @foreach(\App\Models\ActivationCode::whereNotNull('group_name')->where('group_name', '!=', '')->select('group_name')->distinct()->orderBy('group_name')->get() as $code)
                                                        <option value="{{ $code->group_name }}" {{ old('group_name', $partner->group_name) === $code->group_name ? 'selected' : '' }}>{{ $code->group_name }}</option>
                                                    @endforeach
                                                </select>
                                                @error('group_name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                                            </div>

                                            <!-- Registrasi Klien Resmi -->
                                            <div>
                                                <label for="is_client_registered" class="block text-sm font-semibold text-gray-700 mb-1">Registrasi Aplikasi Klien <span class="text-red-500">*</span></label>
                                                <select name="is_client_registered" id="is_client_registered" required class="block w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-white">
                                                    <option value="0" {{ old('is_client_registered', $partner->is_client_registered ? '1' : '0') === '0' ? 'selected' : '' }}>Belum Terdaftar (Unregistered)</option>
                                                    <option value="1" {{ old('is_client_registered', $partner->is_client_registered ? '1' : '0') === '1' ? 'selected' : '' }}>Sudah Terdaftar Resmi (Registered)</option>
                                                </select>
                                                @error('is_client_registered') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                                            </div>
                                            
                                            <!-- Member VIP -->
                                            <div>
                                                <label for="is_vip" class="block text-sm font-semibold text-gray-700 mb-1">Status Member VIP</label>
                                                <select name="is_vip" id="is_vip" class="block w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-white">
                                                    <option value="0" {{ old('is_vip', $partner->is_vip ? '1' : '0') === '0' ? 'selected' : '' }}>Bukan VIP</option>
                                                    <option value="1" {{ old('is_vip', $partner->is_vip ? '1' : '0') === '1' ? 'selected' : '' }}>Member VIP</option>
                                                </select>
                                                @error('is_vip') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                                            </div>

                                            @if($partner->isTeamParent())
                                            <!-- Sistem Rekening Worker Tim (Khusus Mitra & Main Account) -->
                                            <div class="sm:col-span-2 bg-blue-50/70 border border-blue-200 rounded-2xl p-4">
                                                <div class="flex items-start justify-between gap-4">
                                                    <div>
                                                        <label for="bypass_worker_bank_onboarding" class="block text-sm font-bold text-blue-900 mb-1">
                                                            Sistem Rekening Worker Tim
                                                        </label>
                                                        <p class="text-xs text-blue-700 leading-relaxed">
                                                            Atur apakah worker di bawah naungan {{ $partner->roleLabel() }} ini otomatis disalurkan pencairannya lewat rekening induk (tanpa perlu mengisi formulir rekening saat onboarding) atau wajib mengisi rekening pribadi masing-masing.
                                                        </p>
                                                    </div>
                                                </div>
                                                <div class="mt-3">
                                                    <select name="bypass_worker_bank_onboarding" id="bypass_worker_bank_onboarding" class="block w-full px-3.5 py-2.5 border border-blue-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 bg-white font-medium text-slate-800">
                                                        <option value="1" {{ old('bypass_worker_bank_onboarding', $partner->bypassesWorkerBankOnboarding() ? '1' : '0') === '1' ? 'selected' : '' }}>
                                                            🟢 AKTIF: Rekening Terpusat Induk (Bypass Onboarding Rekening Worker)
                                                        </option>
                                                        <option value="0" {{ old('bypass_worker_bank_onboarding', $partner->bypassesWorkerBankOnboarding() ? '1' : '0') === '0' ? 'selected' : '' }}>
                                                            ⚪ NONAKTIF: Rekening Mandiri Worker (Worker Wajib Isi Rekening Sendiri)
                                                        </option>
                                                    </select>
                                                </div>
                                                @error('bypass_worker_bank_onboarding') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                                            </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <!-- Accordion 4: Profil Pajak (NPWP & PTKP) -->
                                <div class="border border-gray-150 rounded-2xl shadow-[0_2px_10px_-4px_rgba(0,0,0,0.02)] bg-white transition-colors duration-200" :class="{'ring-2 ring-violet-100 border-violet-200': activeMenu === 'pajak'}">
                                    <div @click="activeMenu = activeMenu === 'pajak' ? null : 'pajak'" class="px-4 py-4 lg:py-5 flex items-center justify-between cursor-pointer group hover:bg-gray-50 transition-colors">
                                        <div class="flex items-center gap-4">
                                            <div class="w-10 h-10 lg:w-12 lg:h-12 rounded-full bg-violet-50 flex items-center justify-center text-violet-600 group-hover:scale-110 transition-transform">
                                                <svg width="18" height="18" class="lg:w-5 lg:h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"/>
                                                </svg>
                                            </div>
                                            <div>
                                                <h4 class="text-[13px] lg:text-[14px] font-bold text-gray-800 mb-0.5">Profil Pajak (NPWP, Entitas &amp; PTKP)</h4>
                                                <p class="text-[11px] lg:text-xs text-gray-400 font-medium">Acuan perhitungan PPh 21 / PPh 23 oleh Accountant &amp; Tax Manager.</p>
                                            </div>
                                        </div>
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="transition-transform duration-300" :class="{'rotate-90': activeMenu === 'pajak'}">
                                            <polyline points="9 18 15 12 9 6"></polyline>
                                        </svg>
                                    </div>

                                    <div x-show="activeMenu === 'pajak'" class="px-5 lg:px-8 pb-6 lg:pb-8 pt-2 border-t border-gray-100 bg-gray-50/30 rounded-b-2xl">
                                        <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-6">
                                            <div>
                                                <label for="npwp" class="block text-sm font-semibold text-gray-700 mb-1">NPWP / NITKU (15 atau 16 digit)</label>
                                                <input type="text" name="npwp" id="npwp" value="{{ old('npwp', $partner->npwp) }}" placeholder="Contoh: 12.345.678.9-012.000 atau NIK 16 digit" class="block w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                                @error('npwp') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                                            </div>
                                            <div>
                                                <label for="tax_entity_type" class="block text-sm font-semibold text-gray-700 mb-1">Entitas Pajak</label>
                                                <select name="tax_entity_type" id="tax_entity_type" class="block w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                                    <option value="orang_pribadi" {{ old('tax_entity_type', $partner->tax_entity_type ?: 'orang_pribadi') === 'orang_pribadi' ? 'selected' : '' }}>Orang Pribadi (PPh 21 Bukan Pegawai)</option>
                                                    <option value="badan" {{ old('tax_entity_type', $partner->tax_entity_type) === 'badan' ? 'selected' : '' }}>Badan Usaha PT / CV (PPh 23)</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label for="ptkp_status" class="block text-sm font-semibold text-gray-700 mb-1">Status PTKP</label>
                                                <select name="ptkp_status" id="ptkp_status" class="block w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                                    @foreach(['TK/0', 'TK/1', 'TK/2', 'TK/3', 'K/0', 'K/1', 'K/2', 'K/3'] as $ptkp)
                                                        <option value="{{ $ptkp }}" {{ old('ptkp_status', $partner->ptkp_status ?: 'TK/0') === $ptkp ? 'selected' : '' }}>{{ $ptkp }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div>
                                                <label for="is_tax_exempt" class="block text-sm font-semibold text-gray-700 mb-1">Pembebasan Pajak Lokal</label>
                                                <select name="is_tax_exempt" id="is_tax_exempt" class="block w-full px-3.5 py-2.5 border border-gray-200 rounded-xl text-sm bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                                    <option value="0" {{ old('is_tax_exempt', $partner->is_tax_exempt ? '1' : '0') === '0' ? 'selected' : '' }}>Subjek Pajak Normal</option>
                                                    <option value="1" {{ old('is_tax_exempt', $partner->is_tax_exempt ? '1' : '0') === '1' ? 'selected' : '' }}>Dikecualikan (Exempt / SKB)</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Submit Actions -->
                                <div class="mt-6 flex justify-end gap-3 pt-2">
                                    <a href="{{ route('partners.index') }}" class="inline-flex items-center px-6 py-3 bg-white border border-gray-200 rounded-xl font-semibold text-sm text-gray-700 hover:bg-gray-50 transition shadow-sm">
                                        Batal
                                    </a>
                                    <button
                                        type="submit"
                                        :disabled="isSubmitting"
                                        :class="isSubmitting ? 'opacity-60 cursor-not-allowed' : 'hover:from-blue-700 hover:to-indigo-700'"
                                        class="inline-flex items-center gap-2 px-6 py-3 bg-gradient-to-r from-blue-600 to-indigo-600 border border-transparent rounded-xl font-semibold text-sm text-white transition shadow-md shadow-blue-100"
                                    >
                                        <svg x-show="isSubmitting" style="display: none;" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                        </svg>
                                        <span x-text="isSubmitting ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                                    </button>
                                </div>

                            </div>
                        </form>

                        <div class="mt-6 pt-5 border-t border-red-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <div class="text-xs font-bold text-red-700 uppercase tracking-wider">Zona Berbahaya</div>
                                <p class="text-xs text-gray-500 mt-0.5">Menghapus akun akan menghapus profil anggota dan akun login terkait secara permanen.</p>
                            </div>
                            <form
                                action="{{ route('partners.destroy', $partner->id) }}"
                                method="POST"
                                onsubmit="return confirm('Yakin ingin menghapus akun {{ addslashes($partner->full_name) }} ({{ $partner->mitra_id }}) secara permanen?')"
                            >
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    class="inline-flex items-center gap-2 px-5 py-2.5 bg-red-50 hover:bg-red-600 text-red-700 hover:text-white border border-red-200 rounded-xl font-bold text-xs transition shadow-sm"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    Hapus Akun
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                
            </div>
        </div>
    </div>
</x-app-layout>
