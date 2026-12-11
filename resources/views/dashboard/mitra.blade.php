@php
    $isMainAccount = $partner->isMainAccount();
@endphp
<x-app-layout>
    <x-slot:title>{{ $isMainAccount ? 'Dashboard Main Account' : 'Dashboard Mitra' }}</x-slot:title>
    <x-slot:metaDescription>{{ $isMainAccount ? 'Kelola seluruh sub-akun dan pantau performa akun Anda sebagai Main Account KameraKita.' : 'Kelola tim dan pantau performa seluruh Worker di bawah naungan Anda sebagai Mitra Kamerakita.' }}</x-slot:metaDescription>

    <div class="space-y-4 sm:space-y-6" x-data="{ showBanner: true }">

        @if($partner->isMitra() && isset($mitraBusinessesData))
            @php
                $bizSummary = $mitraBusinessesData['summary'];
            @endphp
            <div class="bg-gradient-to-r from-indigo-600 to-slate-900 rounded-2xl p-5 text-white shadow-md flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-white/15 border border-white/20">Commercial Track • Paket Rp 90.000/jam</span>
                    <h2 class="mt-2 text-lg font-extrabold">Bisnis &amp; Kontributor Komersil Binaan Anda</h2>
                    <p class="text-xs text-indigo-100 mt-0.5">
                        <b>{{ $bizSummary['total_businesses'] }}</b> Bisnis &bull;
                        <b>{{ $bizSummary['total_commercial_workers'] }}</b> Kontributor Komersil &bull;
                        <b>{{ $bizSummary['total_approved_hours'] }} jam</b> approved &bull;
                        Komisi Mitra: <b>Rp {{ number_format($bizSummary['total_mitra_commission_idr'], 0, ',', '.') }}</b>
                    </p>
                </div>
                <a href="{{ route('vendor.businesses.index') }}" class="px-4 py-2.5 rounded-xl bg-white text-indigo-700 text-xs font-extrabold shadow-sm hover:bg-indigo-50 transition whitespace-nowrap text-center">
                    Kelola Bisnis Komersil &rarr;
                </a>
            </div>
        @endif
        
        @if(config('features.leaderboard', false) && isset($userRank))
            @if($userRank === 1)
            <!-- Top 1 Banner (Gold) -->
            <div class="rounded-2xl p-4 sm:p-5 shadow-md flex flex-col md:flex-row justify-between items-start md:items-center gap-4 animate-in fade-in slide-in-from-top-4 duration-500" style="background: linear-gradient(135deg, #f59e0b, #fbbf24); color: #ffffff; border: 1px solid #fcd34d;">
                <div class="flex gap-3 sm:gap-4 items-center">
                    <div class="flex items-center justify-center shrink-0 w-10 h-10 sm:w-12 sm:h-12 rounded-full shadow-sm" style="background-color: rgba(255, 255, 255, 0.25);">
                        <span style="font-size: 1.25rem;">🏆</span>
                    </div>
                    <div>
                        <span class="block text-sm sm:text-base font-extrabold tracking-wide uppercase drop-shadow-sm">Tim Anda Peringkat 1 Minggu Ini!</span>
                        <p class="text-xs sm:text-sm font-medium opacity-95">Luar biasa! Seluruh akumulasi durasi tim Anda memimpin posisi teratas di KameraKita!</p>
                    </div>
                </div>
                <a href="{{ url('/leaderboard') }}" class="w-full md:w-auto px-5 py-2 sm:py-2.5 rounded-xl text-xs font-bold shadow-sm transition-transform hover:-translate-y-0.5 text-center whitespace-nowrap" style="background-color: #ffffff; color: #b45309;">
                    Cek Leaderboard
                </a>
            </div>
            @elseif($userRank === 2)
            <!-- Top 2 Banner (Silver) -->
            <div class="rounded-2xl p-4 sm:p-5 shadow-md flex flex-col md:flex-row justify-between items-start md:items-center gap-4 animate-in fade-in slide-in-from-top-4 duration-500" style="background: linear-gradient(135deg, #94a3b8, #cbd5e1); color: #ffffff; border: 1px solid #e2e8f0;">
                <div class="flex gap-3 sm:gap-4 items-center">
                    <div class="flex items-center justify-center shrink-0 w-10 h-10 sm:w-12 sm:h-12 rounded-full shadow-sm" style="background-color: rgba(255, 255, 255, 0.25);">
                        <span style="font-size: 1.25rem;">🥈</span>
                    </div>
                    <div>
                        <span class="block text-sm sm:text-base font-extrabold tracking-wide uppercase drop-shadow-sm">Tim Anda Peringkat 2 Minggu Ini!</span>
                        <p class="text-xs sm:text-sm font-medium opacity-95">Sedikit lagi posisi 1, terus dorong worker Anda untuk merekam!</p>
                    </div>
                </div>
                <a href="{{ url('/leaderboard') }}" class="w-full md:w-auto px-5 py-2 sm:py-2.5 rounded-xl text-xs font-bold shadow-sm transition-transform hover:-translate-y-0.5 text-center whitespace-nowrap" style="background-color: #ffffff; color: #475569;">
                    Cek Leaderboard
                </a>
            </div>
            @elseif($userRank === 3)
            <!-- Top 3 Banner (Bronze) -->
            <div class="rounded-2xl p-4 sm:p-5 shadow-md flex flex-col md:flex-row justify-between items-start md:items-center gap-4 animate-in fade-in slide-in-from-top-4 duration-500" style="background: linear-gradient(135deg, #d97706, #fcd34d); color: #ffffff; border: 1px solid #fde68a;">
                <div class="flex gap-3 sm:gap-4 items-center">
                    <div class="flex items-center justify-center shrink-0 w-10 h-10 sm:w-12 sm:h-12 rounded-full shadow-sm" style="background-color: rgba(255, 255, 255, 0.25);">
                        <span style="font-size: 1.25rem;">🥉</span>
                    </div>
                    <div>
                        <span class="block text-sm sm:text-base font-extrabold tracking-wide uppercase drop-shadow-sm">Tim Anda Peringkat 3 Minggu Ini!</span>
                        <p class="text-xs sm:text-sm font-medium opacity-95">Tim Anda masuk 3 besar se-KameraKita! Terus pertahankan!</p>
                    </div>
                </div>
                <a href="{{ url('/leaderboard') }}" class="w-full md:w-auto px-5 py-2 sm:py-2.5 rounded-xl text-xs font-bold shadow-sm transition-transform hover:-translate-y-0.5 text-center whitespace-nowrap" style="background-color: #ffffff; color: #92400e;">
                    Cek Leaderboard
                </a>
            </div>
            @endif
        @endif

        <!-- Top Banner: YOUR ACCOUNT IS ACTIVE -->
        <template x-if="showBanner">
            <div class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-6 border border-gray-150 shadow-sm flex flex-col md:flex-row justify-between items-start md:items-center gap-4 relative animate-in fade-in slide-in-from-top-4 duration-300">
                <div class="flex gap-3 sm:gap-4 items-start pr-8 md:pr-0">
                    <div class="p-2.5 sm:p-3 bg-indigo-50 text-indigo-650 rounded-xl sm:rounded-2xl shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                    </div>
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="block text-xs font-black tracking-widest text-indigo-650 uppercase">{{ $isMainAccount ? 'MAIN ACCOUNT HUB' : 'RUANG MANAJEMEN TIM' }}</span>
                            @php
                                $bannerRegDate = $partner->registration_date ?? $partner->created_at ?? Auth::user()->created_at;
                            @endphp
                            <span class="inline-flex items-center gap-1 text-[11px] text-gray-500 font-medium bg-gray-50 px-2 py-0.5 rounded-full border border-gray-200">
                                <svg class="w-3 h-3 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                <span>Terdaftar: <strong class="text-gray-700">{{ $bannerRegDate ? \Carbon\Carbon::parse($bannerRegDate)->translatedFormat('d M Y') : '-' }}</strong></span>
                            </span>
                        </div>
                        <p class="text-sm text-gray-500 max-w-xl">
                            @if($isMainAccount)
                                Anda terdaftar sebagai Main Account. Anda mengelola dan memantau seluruh sub-akun kontributor Anda (termasuk OTP Mailbox terpusat) dengan tarif penuh Rp60.000/jam.
                            @else
                                Anda terdaftar sebagai Vendor. Anda mengawasi statistik rekam kerja, status QC, serta penumpukan pending transfer dari tim Worker Anda (Paket Rp60.000/jam: Rp50.000 Worker + Rp10.000 Komisi Mitra).
                            @endif
                        </p>
                        <!-- Progress bar -->
                        <div class="w-full bg-indigo-100 h-2 rounded-full mt-3 overflow-hidden">
                            <div class="bg-indigo-650 h-full rounded-full" style="width: 100%"></div>
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-3 w-full md:w-auto mt-4 md:mt-0">
                    <span class="hidden md:inline-block bg-emerald-50 text-emerald-800 text-[10px] font-black px-3 py-1.5 rounded-full uppercase border border-emerald-100">{{ __('dashboard.general.team_verified') }}</span>
                    {{-- Upload Laporan di-hide sementara sesuai permintaan --}}
                    @if(false)
                    <a href="{{ route('reports.create') }}" class="w-full md:w-auto min-h-9 inline-flex items-center justify-center px-4 py-2 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 rounded-lg text-xs font-bold text-white shadow-md shadow-blue-500/30 transition-all duration-300">
                        {{ __('dashboard.general.submit_new_report') }}
                    </a>
                    @endif
                    <button type="button" aria-label="{{ __('dashboard.general.close_notification') }}" @click="showBanner = false" class="absolute top-4 right-4 w-9 h-9 inline-flex items-center justify-center text-gray-400 hover:text-gray-600 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </div>
        </template>

        {{-- Referral Code Banner --}}
        @if($partner->referral_code)
        <div class="bg-gradient-to-r from-indigo-600 to-violet-600 rounded-2xl sm:rounded-3xl p-5 sm:p-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 shadow-lg">
            <div class="flex items-center gap-4">
                <div class="p-3 bg-white/20 rounded-2xl shrink-0">
                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/>
                    </svg>
                </div>
                <div>
                    <span class="block text-[10px] font-black tracking-widest text-indigo-200 uppercase">{{ __('dashboard.general.your_referral_code') }}</span>
                    <span class="block text-2xl sm:text-3xl font-black text-white font-mono tracking-widest mt-1">{{ $partner->referral_code }}</span>
                    <span class="block text-xs text-indigo-200 mt-1">
                        {{ $isMainAccount ? 'Gunakan atau bagikan kode ini jika ingin mendaftarkan sub-akun baru agar langsung terhubung ke Main Account Anda (Rp60.000/jam).' : 'Bagikan kode ini ke calon Worker yang ingin bergabung di bawah tim Anda.' }}
                    </span>
                </div>
            </div>
            <button onclick="navigator.clipboard.writeText('{{ $partner->referral_code }}').then(() => { this.textContent = '✓ Tersalin!'; setTimeout(() => this.textContent = 'Salin Kode', 1500) })"
                class="shrink-0 px-5 py-2.5 bg-white text-indigo-700 font-bold text-xs uppercase tracking-widest rounded-xl hover:bg-indigo-50 transition shadow">
                Salin Kode
            </button>
        </div>
        @endif

        <!-- Dynamic Holographic Card & Info Balance -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6">
            <!-- Left: Holographic balance card (2 cols) -->
            <div class="lg:col-span-2">
                @if($isMainAccount)
                <x-glass-orb-card 
                    title="Rp{{ number_format($metrics['team_total_earnings'] ?? 0, 0, ',', '.') }}"
                    subtitle="TOTAL PENDAPATAN SUB-AKUN (RATE Rp{{ number_format($metrics['sub_worker_hourly_rate'] ?? 60000, 0, ',', '.') }}/{{ __('dashboard.general.hour') }})"
                    label1="PENDING BAYAR SUB-AKUN"
                    value1="Rp{{ number_format($metrics['team_pending_earnings'] ?? 0, 0, ',', '.') }}"
                    label2="{{ __('dashboard.general.total_hours') }} KERJA"
                    value2="{{ $metrics['total_all_time_hours_formatted'] }}"
                >
                    <x-slot name="actionSlot">
                        <div class="grid grid-cols-2 divide-x divide-slate-200/50 w-full">
                            <a href="{{ route('vendor.workers.index') }}" class="py-4 text-center text-sm font-bold text-blue-700 hover:bg-black/5 transition-colors">
                                Kelola Sub-Akun
                            </a>
                            <a href="{{ route('vendor.reports.index') }}" class="py-4 text-center text-sm font-bold text-slate-700 hover:bg-black/5 transition-colors">
                                QC Tracker Akun
                            </a>
                        </div>
                    </x-slot>
                </x-glass-orb-card>
                @else
                <x-glass-orb-card 
                    title="Rp{{ number_format($metrics['commission_paid_earnings'] + $metrics['commission_pending_earnings'], 0, ',', '.') }}"
                    subtitle="{{ __('dashboard.general.worker_team_commission') }} (RATE Rp{{ number_format($metrics['commission_hourly_rate'], 0, ',', '.') }}/{{ __('dashboard.general.hour') }})"
                    label1="{{ __('dashboard.general.pending_commission') }}"
                    value1="Rp{{ number_format($metrics['commission_pending_earnings'], 0, ',', '.') }}"
                    label2="{{ __('dashboard.general.total_hours') }} KERJA"
                    value2="{{ $metrics['total_all_time_hours_formatted'] }}"
                >
                    <x-slot name="actionSlot">
                        <div class="grid grid-cols-2 divide-x divide-slate-200/50 w-full">
                            <a href="{{ route('vendor.reports.index') }}" class="py-4 text-center text-sm font-bold text-blue-700 hover:bg-black/5 transition-colors">
                                QC Tracker Tim
                            </a>
                            <a href="{{ route('profile.edit') }}" class="py-4 text-center text-sm font-bold text-slate-700 hover:bg-black/5 transition-colors">
                                Edit Profil
                            </a>
                        </div>
                    </x-slot>
                </x-glass-orb-card>
                @endif
            </div>

            <!-- Right: Investment balance card (1 col) - {{ __('dashboard.general.personal_income') }} -->
            <div class="bg-white rounded-2xl sm:rounded-[32px] p-5 sm:p-8 border border-gray-150 shadow-sm flex flex-col justify-between gap-5 min-h-[180px] sm:min-h-[220px]">
                <div>
                    <span class="block text-xs font-bold uppercase tracking-wider text-slate-400 font-mono">{{ __('dashboard.general.personal_income') }} (RATE Rp{{ number_format($metrics['personal_hourly_rate'], 0, ',', '.') }}/{{ __('dashboard.general.hour') }})</span>
                    <h3 class="text-2xl font-black text-slate-800 mt-3">Rp{{ number_format($metrics['personal_paid_earnings'] + $metrics['personal_pending_earnings'], 0, ',', '.') }}</h3>
                    <div class="flex items-center gap-2 mt-2">
                        <span class="text-xs text-slate-400 font-medium">Own Record:</span>
                        <span class="bg-amber-50 border border-amber-100 text-amber-700 text-[10px] font-bold px-2 py-0.5 rounded-full">
                            {{ $metrics['personal_all_time_hours_formatted'] }}
                        </span>
                    </div>
                </div>

                <div class="space-y-2 mt-4">
                    <span class="block text-center text-xs font-bold text-gray-400 py-2 bg-gray-50 border border-gray-150 rounded-xl font-mono">
                        Pending: Rp{{ number_format($metrics['personal_pending_earnings'], 0, ',', '.') }}
                    </span>
                    {{-- Upload Laporan di-hide sementara sesuai permintaan --}}
                    @if(false)
                    <a href="{{ route('reports.create') }}" class="w-full inline-flex items-center justify-center px-4 py-2.5 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 rounded-xl text-xs font-bold text-white shadow-md transition-all duration-300">
                        <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                        </svg>
                        {{ __('dashboard.general.submit_new_report') }}
                    </a>
                    @endif
                    <a href="{{ route('video-submissions.report-history') }}" class="w-full inline-flex items-center justify-center px-4 py-2.5 bg-white border border-gray-200 hover:bg-gray-50 rounded-xl text-xs font-bold text-indigo-600 shadow-sm transition-all duration-300">
                        <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                        </svg>
                        Riwayat QC Pribadi
                    </a>
                </div>
            </div>
        </div>

        <!-- OTHER FEATURES Section -->
        <div class="space-y-3">
            <span class="block text-xs font-black tracking-widest text-slate-400 uppercase font-mono">STATISTIK KELOMPOK</span>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
                <!-- Feature 1: Workers managed -->
                <div class="bg-white rounded-2xl p-5 border border-gray-150 shadow-sm flex flex-col items-center justify-center text-center space-y-2 hover:shadow-md transition">
                    <div class="p-2.5 bg-blue-50 text-blue-600 rounded-xl">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                    </div>
                    <span class="block text-xs font-bold text-gray-800">{{ $isMainAccount ? 'Total Sub-Akun' : 'Total Workers' }}</span>
                    <span class="block text-[10px] text-gray-400 font-medium">{{ $metrics['workers_count'] }} {{ $isMainAccount ? 'Akun' : 'Anggota' }}</span>
                </div>

                <!-- Feature 2: Total Paid Tim -->
                <div class="bg-white rounded-2xl p-5 border border-gray-150 shadow-sm flex flex-col items-center justify-center text-center space-y-2 hover:shadow-md transition">
                    <div class="p-2.5 bg-emerald-50 text-emerald-600 rounded-xl">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <span class="block text-xs font-bold text-gray-800">{{ $isMainAccount ? 'Sudah Dibayar Akun' : 'Sudah Dibayar Tim' }}</span>
                    <span class="block text-[10px] text-gray-400 font-medium font-mono">{{ $metrics['total_paid_hours_formatted'] }}</span>
                </div>

                <!-- Feature 3: WhatsApp Support -->
                <a href="https://wa.me/6287886272647?text=Halo%20Admin%20Kamerakita.id,%20saya%20Vendor%20Koordinator%20ingin%20berkonsultasi%20terkait%20operasional%20tim%20saya." target="_blank" class="bg-white rounded-2xl p-5 border border-gray-150 shadow-sm flex flex-col items-center justify-center text-center space-y-2 hover:shadow-md transition">
                    <div class="p-2.5 bg-indigo-50 text-indigo-650 rounded-xl">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                        </svg>
                    </div>
                    <span class="block text-xs font-bold text-gray-800">Dukungan Pusat</span>
                    <span class="block text-[10px] text-gray-400 font-medium">Bantuan WA Agensi</span>
                </a>

                <!-- Feature 4: Status Pajak / Akun -->
                <div class="bg-white rounded-2xl p-5 border border-gray-150 shadow-sm flex flex-col items-center justify-center text-center space-y-2 hover:shadow-md transition relative">
                    <div class="p-2.5 bg-purple-50 text-purple-600 rounded-xl">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.952 11.952 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </div>
                    <span class="block text-xs font-bold text-gray-800">Status Akun</span>
                    <span class="bg-emerald-50 border border-emerald-100 text-emerald-700 text-[8px] font-black px-2 py-0.5 rounded-full uppercase tracking-wider">
                        ACTIVE
                    </span>
                </div>
            </div>
        </div>

        <!-- CTA Mailbox -->
        <div class="mt-8 bg-white border border-indigo-100 rounded-3xl p-5 md:p-6 shadow-sm flex flex-col md:flex-row items-center justify-between gap-5 transition-all hover:shadow-md hover:border-indigo-200">
            <div class="flex items-center gap-4 w-full md:w-auto">
                <div class="w-14 h-14 rounded-2xl bg-indigo-50 flex items-center justify-center shrink-0 border border-indigo-100">
                    <svg class="w-7 h-7 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-[16px] md:text-lg font-bold text-gray-900 mb-0.5">Kotak Masuk (Mailbox)</h3>
                    <p class="text-gray-500 text-[13px] md:text-sm leading-snug">Cek pesan, pengumuman, dan pembaruan terbaru dari tim KameraKita.</p>
                </div>
            </div>
            
            <a href="{{ route('mailbox.index') }}" class="w-full md:w-auto shrink-0 bg-indigo-600 text-white hover:bg-indigo-700 px-6 py-3 rounded-xl font-bold text-[14px] shadow-sm transition-colors text-center flex items-center justify-center gap-2 group">
                Buka Mailbox
                <svg class="w-4 h-4 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/>
                </svg>
            </a>
        </div>

    </div>
</x-app-layout>
