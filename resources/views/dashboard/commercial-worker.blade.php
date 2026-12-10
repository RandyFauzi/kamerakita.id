<x-app-layout>
    <x-slot name="title">Dashboard Kontributor Komersil</x-slot>

    @php
        $approvedMin = (float) ($commercialAtlasStats['approved_minutes'] ?? $metrics['total_approved_minutes'] ?? 0);
        $workedMin = (float) ($commercialAtlasStats['worked_minutes'] ?? $metrics['total_submitted_minutes'] ?? 0);
        $pendingMin = (float) ($commercialAtlasStats['pending_minutes'] ?? $metrics['total_pending_minutes'] ?? 0);
        $approvedHours = round($approvedMin / 60, 2);
        $workedHours = round($workedMin / 60, 2);
        $pendingHours = round($pendingMin / 60, 2);
        $rate = (int) ($partner->effectiveHourlyRate() ?: \App\Models\Partner::COMMERCIAL_WORKER_HOURLY_RATE_IDR);
        $estimatedIncome = (int) round(($approvedMin / 60) * $rate);
    @endphp

    <div class="max-w-7xl mx-auto py-4 sm:py-6 space-y-6">
        <!-- Header Banner -->
        <div class="bg-gradient-to-br from-slate-900 via-indigo-900 to-indigo-700 rounded-3xl p-6 sm:p-8 text-white shadow-xl">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div class="space-y-2">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-white/15 border border-white/20">
                        Kontributor Komersil &bull; Narrated Hands-On Collection
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">{{ $partner->full_name }}</h1>
                    <p class="text-sm text-indigo-100">
                        Lokasi Bisnis: <b>{{ $business?->business_name ?? 'Bisnis Komersil' }}</b>
                        @if($business)
                            ({{ $business->code }} &bull; {{ $business->city }})
                        @endif
                    </p>
                </div>
                <div class="bg-white/10 backdrop-blur-sm border border-white/20 rounded-2xl px-5 py-3.5 text-right">
                    <div class="text-[11px] font-bold uppercase text-indigo-200">Rate Komersil Anda</div>
                    <div class="text-2xl font-extrabold">Rp {{ number_format($rate, 0, ',', '.') }} <span class="text-xs font-semibold">/ jam</span></div>
                    <div class="text-[11px] text-indigo-100">Bahasa Narasi: {{ ($partner->narration_language ?? 'id') === 'en' ? 'English' : 'Indonesia' }}</div>
                </div>
            </div>
        </div>

        <!-- KPIs -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-emerald-600">Estimasi Pendapatan</div>
                <div class="mt-2 text-2xl font-extrabold text-emerald-700">Rp {{ number_format($estimatedIncome, 0, ',', '.') }}</div>
                <div class="mt-1 text-xs text-slate-500">Berdasarkan jam approved</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Jam Approved</div>
                <div class="mt-2 text-2xl font-extrabold text-slate-900">{{ $approvedHours }} j</div>
                <div class="mt-1 text-xs text-slate-500">Total worked: {{ $workedHours }} j</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-amber-600">Sedang Review</div>
                <div class="mt-2 text-2xl font-extrabold text-amber-700">{{ $pendingHours }} j</div>
                <div class="mt-1 text-xs text-slate-500">Review maks 10 hari kerja</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-indigo-600">Batas Per Aktivitas</div>
                <div class="mt-2 text-2xl font-extrabold text-indigo-700">Maks 10 Video</div>
                <div class="mt-1 text-xs text-slate-500">1–20 menit/video &bull; 1 Akun = 1 HP</div>
            </div>
        </div>

        <!-- Addendum Guidelines -->
        <div class="bg-white rounded-2xl border border-indigo-200 p-6 shadow-sm space-y-3">
            <h2 class="text-base font-extrabold text-slate-900">Panduan Wajib Perekaman Komersil (1618 Robotics)</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs text-slate-600">
                <div class="p-4 rounded-xl bg-emerald-50/70 border border-emerald-200 space-y-1.5">
                    <div class="font-bold text-emerald-900">&#10003; Yang Wajib Dilakukan:</div>
                    <ul class="list-disc pl-4 space-y-1">
                        <li>Narasi <b>live saat merekam</b> (lakukan langkah &rarr; langsung ucapkan apa yang dilakukan), minimal 25 kata/menit.</li>
                        <li>Kamera di kepala/dada, 1080p+, stabil &amp; terang (durasi 1–20 menit/video).</li>
                        <li>1 Akun = 1 HP = 1 Worker; maksimal 10 video untuk aktivitas yang sama.</li>
                        <li>Semua orang yang terlihat di frame wajib berusia <b>18 tahun ke atas</b>.</li>
                    </ul>
                </div>
                <div class="p-4 rounded-xl bg-rose-50/70 border border-rose-200 space-y-1.5">
                    <div class="font-bold text-rose-900">&#10007; Yang Dilarang / Ditolak:</div>
                    <ul class="list-disc pl-4 space-y-1">
                        <li>Pekerjaan rumah tangga biasa (*household chores*, cuci piring, beberes), masak rumahan biasa, *beauty*, olahraga, atau *driving*.</li>
                        <li>Voice-over setelah rekaman selesai, atau ada suara musik/radio/TV di latar belakang.</li>
                        <li>Mengunggah ulang footage yang sama ke pihak lain (wajib eksklusif 1618 Robotics).</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Recent Atlas Tasks -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100">
                <h2 class="text-base font-extrabold text-slate-900">Riwayat Rekaman Terbaru</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs text-slate-500 uppercase bg-slate-50 border-b border-slate-100">
                        <tr>
                            <th class="px-6 py-3 font-bold">Tanggal</th>
                            <th class="px-6 py-3 font-bold">Tugas / Aktivitas</th>
                            <th class="px-6 py-3 font-bold">Worked</th>
                            <th class="px-6 py-3 font-bold">Approved</th>
                            <th class="px-6 py-3 font-bold">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($reports as $task)
                            <tr>
                                <td class="px-6 py-3.5 text-xs text-slate-600">{{ $task->task_date }}</td>
                                <td class="px-6 py-3.5 text-xs font-bold text-slate-900">{{ $task->task_name }}</td>
                                <td class="px-6 py-3.5 text-xs font-mono">{{ round(($task->worked_minutes ?? 0) / 60, 2) }} j</td>
                                <td class="px-6 py-3.5 text-xs font-mono font-bold text-emerald-700">{{ round(($task->approved_minutes ?? 0) / 60, 2) }} j</td>
                                <td class="px-6 py-3.5 text-xs">{{ ucfirst((string) $task->status) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-xs text-slate-500">
                                    Belum ada data rekaman Atlas untuk akun komersil Anda.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
