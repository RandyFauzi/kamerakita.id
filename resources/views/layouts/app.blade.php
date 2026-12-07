<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=0">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        @if (isset($title))
            <title>{{ $title }} | {{ config('app.name', 'Kamerakita.ai') }}</title>
        @else
            <title>{{ config('app.name', 'Kamerakita.ai') }}</title>
        @endif

        @if (isset($metaDescription))
            <meta name="description" content="{{ $metaDescription }}">
        @else
            <meta name="description" content="Platform manajemen partner, rekruter, dan klien Kamerakita.id. Kelola tugas, laporan, dan tagihan Anda dengan mudah dan terstruktur.">
        @endif

        <link rel="icon" href="{{ asset('images/favicon.ico') }}" type="image/x-icon">
        <link rel="shortcut icon" href="{{ asset('images/favicon.ico') }}" type="image/x-icon">
        
        <!-- PWA Meta Tags -->
        <link rel="manifest" href="{{ asset('manifest.json') }}">
        <meta name="theme-color" content="#4f46e5">
        <link rel="apple-touch-icon" href="{{ asset('images/app-icon.png') }}">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="default">
        <meta name="apple-mobile-web-app-title" content="KameraKita">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

        <style>
            body {
                font-family: 'Inter', sans-serif;
            }
        </style>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="antialiased bg-gradient-to-b from-blue-100 to-white text-slate-800 overflow-x-hidden min-h-screen">
        <div class="min-h-screen flex min-w-0">
            <!-- Sidebar Navigation -->
            <x-sidebar />

            <!-- Page Body Content -->
            <div class="flex-1 min-w-0 md:pl-64 flex flex-col min-h-screen">
                <div class="sticky top-0 z-20">
                    <x-account-pov-banner />
                    <!-- Top Navbar -->
                    <x-navbar :header="$header ?? null" />
                </div>

                <!-- Main Content Slot -->
                @php
                    $partner = \App\Models\Partner::where('user_id', Auth::id())->first();
                    $isUser = $partner && $partner->hasStandardPortalAccess();
                @endphp
                <main class="flex-1 min-w-0 px-4 pt-3 sm:p-6 {{ $isUser ? 'pb-28 md:pb-6' : 'pb-6' }}">
                    {{ $slot }}
                </main>
            </div>
        </div>
        <x-floating-calculator />
        
        @php
            $currentUser = Auth::user();
        @endphp
        @if($currentUser && $currentUser->hasFullAdminAccess())
            <x-admin-ai-bot />
        @endif

        <x-push-prompt />
        <x-mobile-bottom-nav />
        <x-ios-install-prompt />

        @if(Auth::check() && ! request()->routeIs('admin.announcements.*'))
            <x-announcement-modal />
        @endif

        @if(
            request()->routeIs('dashboard')
            && Auth::check()
            && Auth::user()->partner
            && ! Auth::user()->hasFullAdminAccess()
            && ! in_array(Auth::user()->role, ['finance', 'hr', 'accountant'], true)
            && Auth::user()->partner->needsNikReminder()
        )
            <x-nik-reminder-modal />
        @endif

        <!-- PWA Service Worker Registration -->
        <script>
            if ('serviceWorker' in navigator) {
                window.addEventListener('load', () => {
                    navigator.serviceWorker.register('/sw.js').catch(err => {
                        console.error('ServiceWorker registration failed: ', err);
                    });
                });
            }
        </script>
    </body>
</html>
