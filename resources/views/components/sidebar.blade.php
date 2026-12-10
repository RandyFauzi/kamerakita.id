<!-- Mobile Sidebar Overlay Backdrop -->
@php
    $partner = \App\Models\Partner::where('user_id', Auth::id())->first();
@endphp<!-- Sidebar Overlay -->
<div class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-50 transition-opacity duration-300 opacity-0 pointer-events-none md:hidden" id="sidebar-overlay" onclick="
    document.getElementById('sidebar').classList.add('-translate-x-full');
    this.classList.add('opacity-0', 'pointer-events-none');
    this.classList.remove('opacity-100', 'pointer-events-auto');
    document.body.classList.remove('overflow-hidden');
"></div>

<!-- Sidebar -->
<div class="fixed inset-y-0 left-0 z-50 w-64 max-w-[85vw] bg-white border-r border-gray-200/60 flex flex-col justify-between transition-transform duration-300 transform md:translate-x-0 -translate-x-full shadow-xl md:shadow-none" id="sidebar" style="z-index: 50; width: min(16rem, 85vw)">
    <div class="flex flex-col h-full overflow-hidden">
        <!-- Logo Header -->
        <div class="h-16 flex items-center justify-between px-5 border-b border-gray-100 shrink-0">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                <img src="{{ asset('images/Logo.webp') }}" alt="Logo" class="h-8 w-auto object-contain">
                <span class="font-black text-slate-800 tracking-tight text-lg truncate">KameraKita<span class="text-blue-600">.ai</span></span>
            </a>
            <!-- Mobile Close Button (X) -->
            <button type="button" aria-label="Tutup menu navigasi" class="w-10 h-10 shrink-0 inline-flex items-center justify-center rounded-lg text-gray-500 hover:text-gray-700 hover:bg-gray-50 md:hidden focus:outline-none" onclick="
                document.getElementById('sidebar').classList.add('-translate-x-full');
                const overlay = document.getElementById('sidebar-overlay');
                overlay.classList.add('opacity-0', 'pointer-events-none');
                overlay.classList.remove('opacity-100', 'pointer-events-auto');
                document.body.classList.remove('overflow-hidden');
            ">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <style>
            details > summary { list-style: none; }
            details > summary::-webkit-details-marker { display: none; }
        </style>

        <!-- Navigation Links -->
        <div class="flex-1 overflow-y-auto overflow-x-hidden p-4 space-y-4 scrollbar-thin scrollbar-thumb-gray-200 scrollbar-track-transparent">
            
            <!-- GROUP 1: UTAMA -->
            <div class="space-y-1">
                <div class="px-3 pb-2 text-[10px] font-bold text-gray-400 uppercase tracking-wider">Menu Utama</div>

                <a href="{{ route('dashboard') }}" class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('dashboard') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                    <svg class="w-5 h-5 mr-3 shrink-0 {{ request()->routeIs('dashboard') ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                    </svg>
                    {{ __('dashboard.sidebar.summary') }}
                </a>

                <a href="{{ route('tasks.index') }}" class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('tasks.*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                    <svg class="w-5 h-5 mr-3 shrink-0 {{ request()->routeIs('tasks.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                    </svg>
                    Daftar Task
                </a>

                <a href="{{ route('panduan.index') }}" class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('panduan.*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                    <svg class="w-5 h-5 mr-3 shrink-0 {{ request()->routeIs('panduan.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                    {{ __('dashboard.sidebar.guide_book') }}
                </a>

                @if(config('features.leaderboard', false))
                <a href="{{ route('leaderboard.index') }}" class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('leaderboard.index') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                    <svg class="w-5 h-5 mr-3 shrink-0 {{ request()->routeIs('leaderboard.index') ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 013 3h-15a3 3 0 013-3m9 0v-3.375c0-.621-.504-1.125-1.125-1.125h-.871m-4.008 0H9.497m5.007 0a7.454 7.454 0 01-.982-3.172M9.497 14.25a7.454 7.454 0 00.981-3.172M5.25 4.236c-.982.143-1.954.317-2.916.52A6.003 6.003 0 007.73 9.728M18.75 4.236c.982.143 1.954.317 2.916.52a6.003 6.003 0 01-5.395 4.972m0 0a8.001 8.001 0 00-1.588-4.982m-1.226 0H9.102m1.226 0a8.001 8.001 0 011.588-4.982" />
                    </svg>
                    {{ __('dashboard.sidebar.leaderboard') }}
                </a>
                @endif

                @if(in_array(Auth::user()->role ?? '', ['superadmin', 'admin']))
                    <a href="{{ route('admin.event') }}" class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('admin.event') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <svg class="w-5 h-5 mr-3 shrink-0 {{ request()->routeIs('admin.event') ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                        </svg>
                        <span class="font-bold">{{ __('dashboard.sidebar.event') }}</span>
                    </a>
                    <a href="{{ route('admin.apk.index') }}" @if(request()->routeIs('admin.apk.index')) aria-current="page" @endif class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('admin.apk.*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <svg aria-hidden="true" class="w-5 h-5 mr-3 shrink-0 {{ request()->routeIs('admin.apk.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v12m-4-4 4 4 4-4M4 16v4h16v-4" />
                        </svg>
                        Unduh APK KameraKita
                    </a>
                @endif

                @if($partner && $partner->hasStandardPortalAccess())
                    <a href="{{ route('mailbox.index') }}" class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('mailbox.*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <svg class="w-5 h-5 mr-3 shrink-0 {{ request()->routeIs('mailbox.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                        {{ __('dashboard.sidebar.mailbox') }}
                    </a>

                    @php
                        $isAstro = false;
                        if ($partner && str_contains(strtoupper($partner->group_name ?? ''), 'ASTRO')) {
                            $isAstro = true;
                        } elseif (Auth::check()) {
                            $isAstro = \App\Models\AtlasWorker::where('user_id', Auth::id())->orWhere('atlas_email', Auth::user()->email)->exists();
                        }
                        
                        // Khusus untuk Superadmin agar bisa preview fitur (opsional)
                        if (Auth::user()->role === 'superadmin') {
                            $isAstro = true;
                        }
                    @endphp

                    <!-- Menu Standar Pekerja (Selalu Ada) -->
                    {{-- Upload Laporan di-hide sementara di semua role sesuai permintaan --}}
                    @if(false)
                    <a href="{{ route('reports.create') }}" class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('reports.*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <svg class="w-5 h-5 mr-3 shrink-0 {{ request()->routeIs('reports.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                        </svg>
                        Upload Laporan
                    </a>
                    @endif
                    <a href="{{ route('video-submissions.report-history') }}" class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('video-submissions.report-history') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <svg class="w-5 h-5 mr-3 shrink-0 {{ request()->routeIs('video-submissions.report-history') ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                        </svg>
                        Riwayat QC Pribadi
                    </a>

                    @if(!Auth::user()->hasFullAdminAccess() && !$partner->isTeamParent())
                        <a href="{{ route('rejections.index') }}" class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('rejections.*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <svg class="w-5 h-5 mr-3 shrink-0 {{ request()->routeIs('rejections.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            Detail Rejection
                        </a>
                    @endif

                    @if($isAstro)
                        <!-- Khusus Group Astro -->
                        <a href="{{ route('astro.recording') }}" class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('astro.*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <svg class="w-5 h-5 mr-3 shrink-0 {{ request()->routeIs('astro.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                            </svg>
                            Recording
                        </a>
                    @endif

                    @if($partner && $partner->isWorker() && app(\App\Services\MainAccountMode::class)->enabled())
                        <a href="{{ route('main-account.request') }}" class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('main-account.*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <svg class="w-5 h-5 mr-3 shrink-0 {{ request()->routeIs('main-account.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                            <span class="flex-1">Ajukan Akun Induk</span>
                            <span class="inline-flex items-center px-1.5 py-0.5 rounded-full text-[9px] font-extrabold bg-blue-100 text-blue-700">
                                BARU
                            </span>
                        </a>
                    @endif
                @endif
            </div>

            <!-- GROUP 2: ADMIN OPERASIONAL -->
            @if(Auth::user()->canAccessQcRoom() || Auth::user()->canAccessPayroll() || Auth::user()->canAccessFinanceJournal() || Auth::user()->hasFullAdminAccess())
            @php
                $isAdminActive = request()->routeIs('video-submissions.*', 'admin.recordings.*', 'admin.households.*', 'admin.boards.*', 'pilot.*', 'admin.finance.*', 'tax.*', 'accounting.*', 'payments.*', 'payroll.*', 'invoices.*', 'partners.*', 'admin.onboardings.*', 'admin.main-account-requests.*', 'admin.password-recoveries.*', 'push-notifications.broadcast.*', 'admin.announcements.*', 'admin.branding.*', 'admin.integrations.mcp.*', 'admin.settings.*');
            @endphp
            <details name="sidebar-menu" class="group border-t border-gray-100 pt-3" {{ $isAdminActive ? 'open' : '' }}>
                <summary class="flex items-center justify-between px-3 py-2 cursor-pointer rounded-xl text-[10px] font-bold text-gray-400 uppercase tracking-wider hover:bg-gray-50 transition-colors">
                    <span>{{ Auth::user()->isAccountantTax() ? 'Portal Akuntan & Pajak' : 'Modul Admin' }}</span>
                    <svg class="w-4 h-4 transition-transform group-open:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </summary>
                <div class="mt-2 space-y-3">
                    
                    <!-- KATEGORI: OPERASIONAL -->
                    @if(Auth::user()->canAccessQcRoom())
                    <div class="space-y-0.5">
                        <div class="px-3 pt-1 pb-1 flex items-center gap-2">
                            <span class="text-[9.5px] font-bold uppercase tracking-wider text-slate-400">Operasional</span>
                            <div class="h-px bg-slate-100 flex-1"></div>
                        </div>

                        @if(in_array(Auth::user()->role, ['admin','superadmin'], true))
                            <a href="{{ route('admin.boards.index') }}" class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('admin.boards.*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                                <svg class="w-5 h-5 mr-3 shrink-0 {{ request()->routeIs('admin.boards.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2" />
                                </svg>
                                Papan Tugas
                            </a>
                            @if(config('features.skilled_trade_pilot', false))
                            <a href="{{ route('pilot.index') }}" class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('pilot.*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                                <svg class="w-5 h-5 mr-3 shrink-0 {{ request()->routeIs('pilot.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
                                </svg>
                                Batch Pilot 1618
                            </a>
                            @endif
                        @endif
                        <a href="{{ route('admin.recordings.index') }}" class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('admin.recordings.*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <svg class="w-5 h-5 mr-3 shrink-0 {{ request()->routeIs('admin.recordings.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 4v16M17 4v16M3 8h4m10 0h4M3 12h18M3 16h4m10 0h4M4 20h16a1 1 0 001-1V5a1 1 0 00-1-1H4a1 1 0 00-1 1v14a1 1 0 001 1z" />
                            </svg>
                            Recording
                        </a>

                        @if(in_array(Auth::user()->role, ['admin','superadmin'], true))
                        <a href="{{ route('admin.households.index') }}" class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('admin.households.*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <svg class="w-5 h-5 mr-3 shrink-0 {{ request()->routeIs('admin.households.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            {{ __('dashboard.sidebar.households_gps') }}
                        </a>
                        @endif
                        <a href="{{ route('rejections.index') }}" class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('rejections.*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <svg class="w-5 h-5 mr-3 shrink-0 {{ request()->routeIs('rejections.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            Detail Rejection
                        </a>
                    </div>
                    @endif

                    <!-- KATEGORI: KEUANGAN & PAJAK -->
                    @if(Auth::user()->canAccessFinanceJournal() || Auth::user()->canAccessTaxCenter() || Auth::user()->canAccessAccountingReports() || Auth::user()->canAccessPayroll())
                    <div class="space-y-0.5">
                        <div class="px-3 pt-1 pb-1 flex items-center gap-2">
                            <span class="text-[9.5px] font-bold uppercase tracking-wider text-slate-400">Keuangan & Pajak</span>
                            <div class="h-px bg-slate-100 flex-1"></div>
                        </div>

                        @if(Auth::user()->canAccessFinanceJournal())
                        <a href="{{ route('admin.finance.index') }}" class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('admin.finance.*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <svg class="w-5 h-5 mr-3 shrink-0 {{ request()->routeIs('admin.finance.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-2 0-3 1-3 2s1 2 3 2 3 1 3 2-1 2-3 2m0-10v12M5 4h14a1 1 0 011 1v14a1 1 0 01-1 1H5a1 1 0 01-1-1V5a1 1 0 011-1z"/></svg>
                            Keuangan
                        </a>
                        @endif

                        @if(Auth::user()->canAccessTaxCenter())
                        <a href="{{ route('tax.index') }}" class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('tax.*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <svg class="w-5 h-5 mr-3 shrink-0 {{ request()->routeIs('tax.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"/></svg>
                            Tax Center (PPh/PPN)
                        </a>
                        @endif

                        @if(Auth::user()->canAccessAccountingReports())
                        <a href="{{ route('accounting.reports.index') }}" class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('accounting.*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <svg class="w-5 h-5 mr-3 shrink-0 {{ request()->routeIs('accounting.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            Laporan Akuntansi
                        </a>
                        @endif

                        @if(Auth::user()->canAccessPayroll())
                        <a href="{{ route('payments.manage') }}" class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('payments.*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <svg class="w-5 h-5 mr-3 shrink-0 {{ request()->routeIs('payments.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                            Pembayaran
                        </a>
                        <a href="{{ route('invoices.index') }}" class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('invoices.*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <svg class="w-5 h-5 mr-3 shrink-0 {{ request()->routeIs('invoices.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            Invoice Klien
                        </a>
                        @endif
                    </div>
                    @endif

                    <!-- KATEGORI: MITRA & PENGGUNA -->
                    @if(Auth::user()->canViewPartnerTaxAudit() || Auth::user()->hasFullAdminAccess())
                    <div class="space-y-0.5">
                        <div class="px-3 pt-1 pb-1 flex items-center gap-2">
                            <span class="text-[9.5px] font-bold uppercase tracking-wider text-slate-400">Mitra & Pengguna</span>
                            <div class="h-px bg-slate-100 flex-1"></div>
                        </div>

                        @if(Auth::user()->canViewPartnerTaxAudit())
                        <a href="{{ route('partners.index') }}" class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('partners.*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <svg class="w-5 h-5 mr-3 shrink-0 {{ request()->routeIs('partners.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                            </svg>
                            {{ Auth::user()->hasFullAdminAccess() ? 'Mitra & Pekerja' : 'Audit Data Mitra' }}
                        </a>
                        @endif

                        @if(Auth::user()->hasFullAdminAccess())
                        <a href="{{ route('admin.onboardings.index') }}" class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('admin.onboardings.*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <svg class="w-5 h-5 mr-3 shrink-0 {{ request()->routeIs('admin.onboardings.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                            </svg>
                            Pendaftar Baru
                        </a>

                        @php $mainAccountEnabled = app(\App\Services\MainAccountMode::class)->enabled(); @endphp
                        <a href="{{ route('admin.main-account-requests.index') }}" class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('admin.main-account-requests.*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <svg class="w-5 h-5 mr-3 shrink-0 {{ request()->routeIs('admin.main-account-requests.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                            </svg>
                            <span class="flex-1 truncate">{{ $mainAccountEnabled ? 'Pengajuan Akun Induk' : 'Arsip Akun Induk' }}</span>
                            @if($mainAccountEnabled)
                                @php
                                    $sidebarPendingMainAccountCount = \Illuminate\Support\Facades\Cache::remember('sidebar_pending_main_account_requests_count', 30, function () {
                                        return \App\Models\MainAccountRequest::where('status', 'pending')->count();
                                    });
                                @endphp
                                @if($sidebarPendingMainAccountCount > 0)
                                    <span class="ml-auto inline-flex items-center justify-center px-2 py-0.5 text-[10px] font-bold leading-none text-amber-800 bg-amber-100 rounded-full">
                                        {{ $sidebarPendingMainAccountCount }}
                                    </span>
                                @endif
                            @endif
                        </a>

                        <a href="{{ route('admin.password-recoveries.index') }}" class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('admin.password-recoveries.*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <svg class="w-5 h-5 mr-3 shrink-0 {{ request()->routeIs('admin.password-recoveries.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                            Password Recoveries
                        </a>
                        @endif
                    </div>
                    @endif

                    <!-- KATEGORI: SISTEM & ALAT -->
                    @if(Auth::user()->hasFullAdminAccess())
                    <div class="space-y-0.5">
                        <div class="px-3 pt-1 pb-1 flex items-center gap-2">
                            <span class="text-[9.5px] font-bold uppercase tracking-wider text-slate-400">Sistem & Alat</span>
                            <div class="h-px bg-slate-100 flex-1"></div>
                        </div>

                        <a href="{{ route('admin.settings.index') }}" class="flex items-center rounded-xl px-3 py-2 text-sm font-semibold {{ request()->routeIs('admin.settings.*') ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-50' }}">
                            Pengaturan
                        </a>

                        <a href="{{ route('push-notifications.broadcast.index') }}" class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('push-notifications.broadcast.*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <svg class="w-5 h-5 mr-3 shrink-0 {{ request()->routeIs('push-notifications.broadcast.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>
                            Broadcast Notif
                        </a>

                        <a href="{{ route('admin.announcements.index') }}" class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('admin.announcements.*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <svg class="w-5 h-5 mr-3 shrink-0 {{ request()->routeIs('admin.announcements.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" />
                            </svg>
                            Pop-up Informasi
                        </a>

                        <a href="{{ route('admin.branding.index') }}" class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('admin.branding.*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <svg class="w-5 h-5 mr-3 shrink-0 {{ request()->routeIs('admin.branding.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            Branding Landing
                        </a>

                        <a href="{{ route('admin.integrations.mcp.index') }}" class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('admin.integrations.mcp.*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <svg class="w-5 h-5 mr-3 shrink-0 {{ request()->routeIs('admin.integrations.mcp.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                            </svg>
                            Integrasi MCP
                        </a>
                    </div>
                    @endif

                </div>
            </details>
            @endif

            <!-- GROUP 3: BUSINESS OWNER / VENDOR / MITRA / MAIN ACCOUNT -->
            @if($partner && $partner->isBusinessOwner())
            @php
                $isBizActive = request()->routeIs('business.*');
            @endphp
            <details name="sidebar-menu" class="group border-t border-gray-100 pt-3" {{ $isBizActive ? 'open' : '' }}>
                <summary class="flex items-center justify-between px-3 py-2 cursor-pointer rounded-xl text-[10px] font-bold text-gray-400 uppercase tracking-wider hover:bg-gray-50 transition-colors">
                    <span>Business Owner</span>
                    <svg class="w-4 h-4 transition-transform group-open:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </summary>
                <div class="mt-1 space-y-0.5">
                    <a href="{{ route('business.workers.index') }}" class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('business.workers.*') ? 'bg-indigo-50 text-indigo-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <svg class="w-5 h-5 mr-3 shrink-0 {{ request()->routeIs('business.workers.*') ? 'text-indigo-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        Kontributor Komersil
                    </a>
                </div>
            </details>
            @elseif($partner && $partner->isTeamParent())
            @php
                $isVendorActive = request()->routeIs('vendor.workers.*', 'vendor.businesses.*', 'vendor.reports.*', 'vendor.payments.*', 'vendor.recordings.*');
            @endphp
            <details name="sidebar-menu" class="group border-t border-gray-100 pt-3" {{ $isVendorActive ? 'open' : '' }}>
                <summary class="flex items-center justify-between px-3 py-2 cursor-pointer rounded-xl text-[10px] font-bold text-gray-400 uppercase tracking-wider hover:bg-gray-50 transition-colors">
                    <span>{{ $partner->isMainAccount() ? 'Main Account' : 'Vendor Operasional' }}</span>
                    <svg class="w-4 h-4 transition-transform group-open:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </summary>
                <div class="mt-1 space-y-0.5">
                    <a href="{{ route('vendor.workers.index') }}" class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('vendor.workers.*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <svg class="w-5 h-5 mr-3 shrink-0 {{ request()->routeIs('vendor.workers.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                        </svg>
                        {{ $partner->isMainAccount() ? 'Sub-Akun Saya' : __('dashboard.sidebar.team_worker_data') }}
                    </a>
                    @if($partner->isMitra())
                    <a href="{{ route('vendor.businesses.index') }}" class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('vendor.businesses.*') ? 'bg-indigo-50 text-indigo-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <svg class="w-5 h-5 mr-3 shrink-0 {{ request()->routeIs('vendor.businesses.*') ? 'text-indigo-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                        Bisnis Komersil
                    </a>
                    @endif
                    <a href="{{ route('vendor.recordings.index') }}" @if(request()->routeIs('vendor.recordings.*')) aria-current="page" @endif class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('vendor.recordings.*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <svg aria-hidden="true" class="w-5 h-5 mr-3 shrink-0 {{ request()->routeIs('vendor.recordings.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l5-3v10l-5-3M4 6h9a2 2 0 012 2v8a2 2 0 01-2 2H4a2 2 0 01-2-2V8a2 2 0 012-2z"/></svg>
                        {{ $partner->isMainAccount() ? 'Recording Akun' : 'Recording Tim' }}
                    </a>
                    <a href="{{ route('rejections.index') }}" class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('rejections.*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <svg aria-hidden="true" class="w-5 h-5 mr-3 shrink-0 {{ request()->routeIs('rejections.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        Detail Rejection
                    </a>
                    <a href="{{ route('vendor.reports.index') }}" class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('vendor.reports.*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <svg class="w-5 h-5 mr-3 shrink-0 {{ request()->routeIs('vendor.reports.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                        </svg>
                        {{ $partner->isMainAccount() ? 'QC Tracker Akun' : __('dashboard.sidebar.team_qc_tracker') }}
                    </a>
                    <a href="{{ route('vendor.payments.index') }}" class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('vendor.payments.*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <svg class="w-5 h-5 mr-3 shrink-0 {{ request()->routeIs('vendor.payments.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Riwayat {{ __('dashboard.sidebar.payments') }}
                    </a>
                </div>
            </details>
            @endif

            <!-- GROUP 4: SISTEM (Superadmin) -->
            @if(Auth::user()->role === 'superadmin' || Auth::user()->email === 'randyfauzi24@gmail.com')
            @php
                $isSistemActive = request()->routeIs('activation-codes.*', 'admin-users.*', 'telescope');
            @endphp
            <details name="sidebar-menu" class="group border-t border-gray-100 pt-3" {{ $isSistemActive ? 'open' : '' }}>
                <summary class="flex items-center justify-between px-3 py-2 cursor-pointer rounded-xl text-[10px] font-bold text-gray-400 uppercase tracking-wider hover:bg-gray-50 transition-colors">
                    <span>Sistem Akses</span>
                    <svg class="w-4 h-4 transition-transform group-open:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </summary>
                <div class="mt-1 space-y-0.5">
                    <a href="{{ route('activation-codes.index') }}" class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('activation-codes.*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <svg class="w-5 h-5 mr-3 shrink-0 {{ request()->routeIs('activation-codes.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                        </svg>
                        Kode Aktivasi
                    </a>
                    <a href="{{ route('admin-users.index') }}" class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('admin-users.*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <svg class="w-5 h-5 mr-3 shrink-0 {{ request()->routeIs('admin-users.*') ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                        Admin Users
                    </a>

                    @if(Auth::user()->email === 'randyfauzi24@gmail.com')
                    <a href="{{ url('telescope') }}" target="_blank" class="group flex items-center px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-200 text-slate-600 hover:bg-slate-50 hover:text-slate-900">
                        <svg class="w-5 h-5 mr-3 shrink-0 text-slate-400 group-hover:text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        Telescope
                    </a>
                    @endif
                </div>
            </details>
            @endif
        </div>

        <!-- User Profile Footer -->
        <div class="p-4 border-t border-gray-100 bg-gray-50/50 flex items-center justify-between shrink-0">
            <div class="flex items-center gap-3 min-w-0 flex-1 pr-2">
                <div class="relative w-9 h-9 shrink-0 flex items-center justify-center">
                    @if($partner && $partner->is_vip)
                        <img src="{{ asset('images/Assest/Border.webp') }}" class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 pointer-events-none z-20" style="width: 54px; height: 54px; max-width: none;" alt="VIP Border">
                    @endif
                    <div class="w-full h-full rounded-full overflow-hidden flex items-center justify-center relative z-10 {{ $partner && $partner->is_vip ? 'bg-gray-900' : 'bg-indigo-600' }}">
                        @if(Auth::user()->avatar)
                            <img src="{{ route('avatar.show', ['path' => Auth::user()->avatar]) }}" class="w-full h-full object-cover">
                        @elseif($partner && $partner->is_vip)
                            <svg class="w-6 h-6 text-gray-500 mt-2" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M24 20.993V24H0v-2.996A14.977 14.977 0 0112.004 15c4.904 0 9.26 2.354 11.996 5.993zM16.002 8.999a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                        @else
                            <span class="text-white font-bold">{{ strtoupper(substr(Auth::user()->name, 0, 1)) }}</span>
                        @endif
                    </div>
                </div>
                <a href="{{ route('profile.edit') }}" class="overflow-hidden">
                    <span class="block text-sm font-bold text-gray-900 truncate">{{ Auth::user()->name }}</span>
                    <div class="flex items-center gap-1.5 mt-0.5">
                        <span class="block text-[10px] text-gray-400 font-semibold uppercase tracking-wider">
                            @if($partner && $partner->effectiveRole() === 'worker')
                                Kontributor
                            @elseif($partner && $partner->effectiveRole() === 'mitra')
                                Mitra (Koordinator)
                            @elseif($partner && $partner->effectiveRole() === 'main_account')
                                Main Account
                            @elseif($partner && $partner->effectiveRole() === 'rekruter')
                                Rekruter
                            @else
                                {{ Auth::user()->roleLabel() }}
                            @endif
                        </span>
                        @if($partner && $partner->is_vip)
                        <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded text-[8px] font-bold tracking-wide text-white bg-gradient-to-r from-[#4CA5FF] to-[#60E0FF] border-0 uppercase shadow-[0_4px_12px_rgba(76,165,255,0.4)]">
                            <svg class="w-2.5 h-2.5 text-white drop-shadow-sm" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.381z" clip-rule="evenodd"/></svg>
                            VIP
                        </span>
                        @endif
                    </div>
                </a>
            </div>
            
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="p-1.5 text-gray-400 hover:text-red-650 hover:bg-red-50 rounded-lg transition-colors" title="Keluar">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                </button>
            </form>
        </div>
    </div>
</div>

<!-- Fallback for older browsers that don't support <details name=""> -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const details = document.querySelectorAll('details[name="sidebar-menu"]');
        details.forEach((targetDetail) => {
            targetDetail.addEventListener('toggle', () => {
                if (targetDetail.open) {
                    details.forEach((detail) => {
                        if (detail !== targetDetail) {
                            detail.removeAttribute('open');
                        }
                    });
                }
            });
        });
    });
</script>
