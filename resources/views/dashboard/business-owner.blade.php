<x-app-layout>
    <x-slot name="title">Dashboard Business Owner</x-slot>

    @php
        $summary = $businessData['summary'] ?? [];
        $workers = $businessData['workers'] ?? collect();
        $referralLink = route('register', ['ref' => $partner->referral_code]);
    @endphp

    <div class="max-w-7xl mx-auto py-4 sm:py-6 space-y-6">
        <!-- Header Banner -->
        <div class="bg-gradient-to-br from-indigo-600 via-indigo-700 to-slate-900 rounded-3xl p-6 sm:p-8 text-white shadow-xl">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-white/15 backdrop-blur-sm border border-white/20">
                            Business Owner • Commercial Track
                        </span>
                        @if($business?->site_permission_signed_at)
                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-400/20 text-emerald-100 border border-emerald-300/30">
                                &#10003; Site Permission Signed
                            </span>
                        @endif
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                        {{ $business?->business_name ?? $partner->full_name }}
                    </h1>
                    <p class="text-sm text-indigo-100">
                        {{ $business?->code }} &bull; {{ $business?->categoryLabel() }} &bull; {{ $business?->city }}, {{ $business?->province }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route('business.workers.index') }}" class="px-4 py-2.5 rounded-xl bg-white text-indigo-700 font-bold text-xs shadow-sm hover:bg-indigo-50 transition">
                        + Kelola Kontributor Komersil
                    </a>
                    <button
                        type="button"
                        onclick="navigator.clipboard.writeText('{{ $referralLink }}'); this.textContent='Link Disalin!'; setTimeout(() => this.textContent='Salin Link Referral', 2000)"
                        class="px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-white font-bold text-xs transition"
                    >
                        Salin Link Referral
                    </button>
                </div>
            </div>
        </div>

        <!-- KPI Grid -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Kontributor Komersil</div>
                <div class="mt-2 text-2xl font-extrabold text-slate-900">{{ number_format($summary['workers_count'] ?? 0) }}</div>
                <div class="mt-1 text-xs text-slate-500">{{ number_format($summary['active_workers_count'] ?? 0) }} akun aktif</div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-emerald-600">Total Jam Approved</div>
                <div class="mt-2 text-2xl font-extrabold text-emerald-700">{{ number_format($summary['total_approved_hours'] ?? 0, 1) }} j</div>
                <div class="mt-1 text-xs text-slate-500">Pending: {{ number_format($summary['total_pending_hours'] ?? 0, 1) }} j</div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-indigo-600">Komisi Owner (Rp 10rb/j)</div>
                <div class="mt-2 text-2xl font-extrabold text-indigo-700">Rp {{ number_format($summary['owner_commission_idr'] ?? 0, 0, ',', '.') }}</div>
                <div class="mt-1 text-xs text-slate-500">Hak bersih Business Owner</div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Total Paket (Rp 80rb/j)</div>
                <div class="mt-2 text-2xl font-extrabold text-slate-900">Rp {{ number_format($summary['total_owner_package_idr'] ?? 0, 0, ',', '.') }}</div>
                <div class="mt-1 text-xs text-slate-500">Worker Rp 70rb + Owner Rp 10rb</div>
            </div>
        </div>

        <!-- Addendum Rules Banner -->
        <div class="bg-amber-50 border border-amber-200 rounded-2xl p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="text-sm font-extrabold text-amber-900">Aturan Project Narrated Hands-On Collection (1618 Robotics)</div>
                <p class="text-xs text-amber-800 leading-relaxed">
                    <b>1 Akun = 1 HP = 1 Worker</b>, maksimal <b>10x rekaman</b> untuk aktivitas yang sama (durasi 1–20 menit/rekaman).
                    Narasi wajib dilakukan <b>secara live saat merekam</b> (&ge; 25 kata/menit, tanpa musik/TV, semua orang di frame usia 18+).
                </p>
            </div>
            <div class="shrink-0 text-xs font-mono bg-white px-3 py-2 rounded-xl border border-amber-200 text-amber-900">
                Kode Referral: <b>{{ $partner->referral_code }}</b>
            </div>
        </div>

        <!-- Commercial Workers Summary Table -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Performa Kontributor Komersil</h2>
                    <p class="text-xs text-slate-500">Ringkasan rekaman &amp; estimasi pendapatan kontributor di lokasi bisnis Anda (Rate Rp 70.000/jam).</p>
                </div>
                <a href="{{ route('business.workers.index') }}" class="text-xs font-bold text-indigo-600 hover:text-indigo-800">Kelola Semua &rarr;</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs text-slate-500 uppercase bg-slate-50 border-b border-slate-100">
                        <tr>
                            <th class="px-6 py-3 font-bold">Kontributor</th>
                            <th class="px-6 py-3 font-bold">Bahasa Narasi</th>
                            <th class="px-6 py-3 font-bold">Worked / Approved</th>
                            <th class="px-6 py-3 font-bold">Estimasi Worker (Rp 70rb/j)</th>
                            <th class="px-6 py-3 font-bold">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($workers as $w)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-6 py-4">
                                    <div class="font-bold text-slate-900">{{ $w['name'] }}</div>
                                    <div class="text-xs text-slate-400">{{ $w['mitra_id'] }} &bull; {{ $w['email'] }}</div>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $w['narration_language'] === 'en' ? 'bg-indigo-50 text-indigo-700' : 'bg-slate-100 text-slate-700' }}">
                                        {{ $w['narration_language'] === 'en' ? 'English' : 'Indonesia' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 font-mono text-xs">
                                    <span class="font-bold text-slate-900">{{ $w['approved_hours'] }} j</span>
                                    <span class="text-slate-400">/ {{ $w['worked_hours'] }} j worked</span>
                                </td>
                                <td class="px-6 py-4 font-bold text-emerald-700">
                                    Rp {{ number_format($w['estimated_income_idr'], 0, ',', '.') }}
                                </td>
                                <td class="px-6 py-4">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $w['status'] === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                        {{ ucfirst($w['status']) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-sm text-slate-500">
                                    Belum ada kontributor komersil. Klik <b>+ Kelola Kontributor Komersil</b> untuk menambahkan worker di lokasi bisnis Anda.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
