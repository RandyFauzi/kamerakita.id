<x-app-layout>
    <x-slot:title>Detail Rejection</x-slot:title>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
            <div class="flex flex-wrap items-center gap-2.5">
                <h2 class="font-bold text-xl sm:text-2xl text-gray-800 leading-tight">Detail Rejection</h2>
                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-[11px] font-bold uppercase tracking-wider {{ $isAdmin ? 'bg-blue-50 text-blue-700' : ($isTeamParent ? 'bg-indigo-50 text-indigo-700' : 'bg-slate-100 text-slate-700') }}">
                    {{ $isAdmin ? 'Semua Akun' : ($isTeamParent ? 'Tim & Akun Saya' : 'Akun Pribadi') }}
                </span>
            </div>
            <div class="inline-flex items-center gap-2 bg-white px-3 py-1.5 rounded-xl border border-gray-100 shadow-sm text-xs sm:text-sm font-medium text-gray-600">
                <svg class="w-4 h-4 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                <span>Periode: <strong class="text-gray-800">{{ $periodLabel }}</strong></span>
            </div>
        </div>
    </x-slot>

    @php
        $fmtMin = static function (float|int $minutes): string {
            $m = (int) round((float) $minutes);
            $h = intdiv($m, 60);
            $rem = $m % 60;
            return $h > 0 ? "{$h}j {$rem}m" : "{$rem}m";
        };
    @endphp

    <div class="py-2 sm:py-6 space-y-5">
        <!-- Filter Bar -->
        <div class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-5 border border-gray-100 shadow-sm">
            <form action="{{ route('rejections.index') }}" method="GET" x-data="{ period: '{{ $periodKey }}' }" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                <input type="hidden" name="tab" value="{{ $activeTab }}">
                @if($selectedReason !== '')
                    <input type="hidden" name="reason" value="{{ $selectedReason }}">
                @endif

                <div class="lg:col-span-3 min-w-0">
                    <label for="period" class="block text-[11px] font-bold uppercase tracking-wider text-gray-400 mb-1.5">Periode</label>
                    <select id="period" name="period" x-model="period" class="w-full rounded-xl border-gray-200 text-sm py-2.5 bg-white focus:border-rose-500 focus:ring-rose-500">
                        <option value="current">Periode Ini</option>
                        <option value="previous">Periode Sebelumnya</option>
                        <option value="30d">30 Hari Terakhir</option>
                        <option value="all">Semua Waktu</option>
                        <option value="custom">Custom Tanggal</option>
                    </select>
                </div>

                <div x-show="period === 'custom'" style="{{ $periodKey === 'custom' ? '' : 'display: none;' }}" class="lg:col-span-2 min-w-0">
                    <label for="start_date" class="block text-[11px] font-bold uppercase tracking-wider text-gray-400 mb-1.5">Dari Tanggal</label>
                    <input type="date" id="start_date" name="start_date" value="{{ $startDate }}" class="w-full rounded-xl border-gray-200 text-sm py-2.5 bg-white">
                </div>

                <div x-show="period === 'custom'" style="{{ $periodKey === 'custom' ? '' : 'display: none;' }}" class="lg:col-span-2 min-w-0">
                    <label for="end_date" class="block text-[11px] font-bold uppercase tracking-wider text-gray-400 mb-1.5">Sampai Tanggal</label>
                    <input type="date" id="end_date" name="end_date" value="{{ $endDate }}" class="w-full rounded-xl border-gray-200 text-sm py-2.5 bg-white">
                </div>

                <div class="lg:col-span-2 min-w-0">
                    <label for="source" class="block text-[11px] font-bold uppercase tracking-wider text-gray-400 mb-1.5">Sumber</label>
                    <select id="source" name="source" class="w-full rounded-xl border-gray-200 text-sm py-2.5 bg-white">
                        <option value="">Semua</option>
                        <option value="1618" @selected($source === '1618')>1618</option>
                        <option value="atlas" @selected($source === 'atlas')>Atlas</option>
                    </select>
                </div>

                <div class="sm:col-span-2 min-w-0" :class="period === 'custom' ? 'lg:col-span-3' : 'lg:col-span-5'">
                    <label for="search" class="block text-[11px] font-bold uppercase tracking-wider text-gray-400 mb-1.5">Pencarian</label>
                    <input type="text" id="search" name="search" value="{{ $search }}" placeholder="{{ ($isAdmin || $isTeamParent) ? 'Cari email, task, atau note...' : 'Cari nama task atau note...' }}" class="w-full rounded-xl border-gray-200 text-sm py-2.5 px-3.5 bg-white">
                </div>

                <div class="sm:col-span-2 lg:col-span-2 flex items-center gap-2">
                    <button type="submit" class="flex-1 lg:flex-none w-full px-5 py-2.5 rounded-xl bg-gray-900 hover:bg-gray-800 text-white text-sm font-bold transition shadow-sm whitespace-nowrap">
                        Terapkan
                    </button>
                    @if($search !== '' || $selectedReason !== '' || $source !== '' || $periodKey !== 'current')
                        <a href="{{ route('rejections.index') }}" class="px-4 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-semibold transition whitespace-nowrap">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- 3 Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-5 items-stretch">
            <!-- Card 1: Total Rejected -->
            <div class="rounded-3xl p-5 sm:p-6 text-white relative overflow-hidden h-full flex flex-col justify-between min-w-0" style="border-radius: 24px; background: linear-gradient(135deg, #e11d48 0%, #9f1239 100%); box-shadow: 0 12px 30px -10px rgba(225, 29, 72, 0.45);">
                <div class="flex justify-between items-start gap-3 mb-4">
                    <span class="text-[11px] font-bold uppercase tracking-widest text-rose-100">Total Jam Ditolak</span>
                    <div class="w-9 h-9 rounded-full bg-white/15 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    </div>
                </div>
                <div>
                    <div class="font-black tracking-tight tabular-nums leading-none" style="font-size: clamp(1.75rem, 2.2vw, 2.35rem);">
                        {{ $fmtMin($summary['total_rejected_minutes']) }}
                    </div>
                    <p class="mt-2.5 text-xs text-rose-100 font-medium">
                        <span class="font-bold text-white">{{ $summary['rejected_percent'] }}%</span> dari {{ $fmtMin($summary['total_worked_minutes']) }} total rekaman
                    </p>
                </div>
            </div>

            <!-- Card 2: Workers / Tasks Impacted -->
            <div class="bg-white rounded-3xl p-5 sm:p-6 border border-gray-100 shadow-sm h-full flex flex-col justify-between min-w-0" style="border-radius: 24px;">
                <div class="flex justify-between items-start gap-3 mb-4">
                    <span class="text-[11px] font-bold uppercase tracking-widest text-gray-400">
                        {{ ($isAdmin || $isTeamParent) ? 'Akun Terdampak' : 'Task Ditolak' }}
                    </span>
                    <div class="w-9 h-9 rounded-full bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </div>
                </div>
                <div>
                    @if($isAdmin || $isTeamParent)
                        <div class="font-black text-gray-900 tracking-tight tabular-nums leading-none" style="font-size: clamp(1.65rem, 2vw, 2.2rem);">
                            {{ number_format($summary['workers_with_rejections']) }}
                        </div>
                        <p class="mt-2.5 text-xs text-gray-500 font-medium">
                            dari <span class="font-bold text-gray-700">{{ number_format($summary['total_workers']) }}</span> akun yang merekam ({{ number_format($summary['rejected_tasks_count']) }} task)
                        </p>
                    @else
                        <div class="font-black text-gray-900 tracking-tight tabular-nums leading-none" style="font-size: clamp(1.65rem, 2vw, 2.2rem);">
                            {{ number_format($summary['rejected_tasks_count']) }}
                        </div>
                        <p class="mt-2.5 text-xs text-gray-500 font-medium">
                            rekaman memiliki durasi ditolak pada periode ini
                        </p>
                    @endif
                </div>
            </div>

            <!-- Card 3: Main Reason -->
            <div class="bg-white rounded-3xl p-5 sm:p-6 border border-gray-100 shadow-sm h-full flex flex-col justify-between min-w-0" style="border-radius: 24px;">
                <div class="flex justify-between items-start gap-3 mb-4">
                    <span class="text-[11px] font-bold uppercase tracking-widest text-gray-400">Alasan Utama</span>
                    <div class="w-9 h-9 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </div>
                </div>
                <div>
                    <div class="font-black text-gray-900 tracking-tight leading-snug truncate" style="font-size: clamp(1.25rem, 1.7vw, 1.75rem);" title="{{ $mainReason['reason'] ?? '-' }}">
                        {{ $mainReason['reason'] ?? 'Tidak Ada Rejection' }}
                    </div>
                    <p class="mt-2.5 text-xs text-gray-500 font-medium">
                        @if($mainReason)
                            <span class="font-bold text-rose-600">{{ $fmtMin($mainReason['rejected_minutes']) }}</span> ditolak · {{ number_format($mainReason['tasks_count']) }} task
                        @else
                            Semua rekaman bersih pada periode ini
                        @endif
                    </p>
                </div>
            </div>
        </div>

        <!-- Reasons Given Breakdown -->
        <div class="bg-white rounded-2xl sm:rounded-3xl p-5 sm:p-6 border border-gray-100 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                <div>
                    <h3 class="text-base font-bold text-gray-900">Alasan Penolakan (Reasons Given)</h3>
                    <p class="text-xs text-gray-400 mt-0.5">Klik alasan di bawah untuk memfilter daftar akun dan task.</p>
                </div>
                @if($selectedReason !== '')
                    <a href="{{ route('rejections.index', array_filter(['period' => $periodKey, 'start_date' => $startDate, 'end_date' => $endDate, 'source' => $source, 'search' => $search, 'tab' => $activeTab])) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-rose-50 text-rose-700 text-xs font-bold hover:bg-rose-100 transition">
                        Filter: {{ $selectedReason }} &times;
                    </a>
                @endif
            </div>

            @if($reasonsBreakdown->isEmpty())
                <div class="py-8 text-center text-sm text-gray-400 bg-gray-50 rounded-2xl border border-dashed border-gray-200">
                    Tidak ada data penolakan pada filter/periode ini.
                </div>
            @else
                <div class="space-y-2.5">
                    @foreach($reasonsBreakdown as $item)
                        @php
                            $isSelected = $selectedReason === $item['reason'];
                            $barPct = $maxReasonMinutes > 0 ? max(2, round(($item['rejected_minutes'] / $maxReasonMinutes) * 100, 1)) : 0;
                            $reasonUrl = route('rejections.index', array_filter([
                                'period' => $periodKey,
                                'start_date' => $periodKey === 'custom' ? $startDate : null,
                                'end_date' => $periodKey === 'custom' ? $endDate : null,
                                'source' => $source !== '' ? $source : null,
                                'search' => $search !== '' ? $search : null,
                                'tab' => $activeTab,
                                'reason' => $isSelected ? null : $item['reason'],
                            ]));
                        @endphp
                        <a href="{{ $reasonUrl }}" class="block rounded-xl px-3 py-2 transition {{ $isSelected ? 'bg-rose-50 ring-1 ring-rose-200' : 'hover:bg-gray-50' }}">
                            <div class="grid grid-cols-1 sm:grid-cols-12 items-center gap-2 sm:gap-4">
                                <div class="sm:col-span-3 text-xs sm:text-sm font-semibold {{ $isSelected ? 'text-rose-800' : 'text-gray-800' }} truncate" title="{{ $item['reason'] }}">
                                    {{ $item['reason'] }}
                                </div>
                                <div class="sm:col-span-6">
                                    <div class="w-full h-3 bg-gray-100 rounded-full overflow-hidden">
                                        <div class="h-full rounded-full transition-all duration-300" style="width: {{ $barPct }}%; background: linear-gradient(90deg, #e11d48 0%, #be123c 100%);"></div>
                                    </div>
                                </div>
                                <div class="sm:col-span-3 flex items-center justify-between sm:justify-end gap-2 text-xs tabular-nums">
                                    <span class="font-bold text-gray-900">{{ $fmtMin($item['rejected_minutes']) }}</span>
                                    <span class="text-gray-400">&middot; {{ ($isAdmin || $isTeamParent) ? $item['workers_count'] . ' akun' : $item['tasks_count'] . ' task' }}</span>
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Tabs & Detail Table -->
        <div class="bg-white rounded-2xl sm:rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="px-5 pt-4 border-b border-gray-100 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    @if($isAdmin || $isTeamParent)
                        <a href="{{ route('rejections.index', array_merge(request()->query(), ['tab' => 'workers', 'page' => null])) }}"
                           class="px-4 py-2.5 text-xs sm:text-sm font-bold border-b-2 transition {{ $activeTab === 'workers' ? 'border-rose-600 text-rose-600' : 'border-transparent text-gray-500 hover:text-gray-800' }}">
                            Per Akun ({{ number_format($summary['workers_with_rejections']) }})
                        </a>
                    @endif
                    <a href="{{ route('rejections.index', array_merge(request()->query(), ['tab' => 'tasks', 'page' => null])) }}"
                       class="px-4 py-2.5 text-xs sm:text-sm font-bold border-b-2 transition {{ $activeTab === 'tasks' ? 'border-rose-600 text-rose-600' : 'border-transparent text-gray-500 hover:text-gray-800' }}">
                        Per Task / Rekaman ({{ number_format($summary['rejected_tasks_count']) }})
                    </a>
                </div>
            </div>

            @if($activeTab === 'workers' && ($isAdmin || $isTeamParent))
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-gray-600">
                        <thead class="bg-gray-50 text-[11px] uppercase text-gray-500 border-b border-gray-100">
                            <tr>
                                <th class="px-5 py-3.5 font-bold">Akun Worker</th>
                                <th class="px-5 py-3.5 font-bold text-center">Total</th>
                                <th class="px-5 py-3.5 font-bold text-center">Approved</th>
                                <th class="px-5 py-3.5 font-bold text-center">Pending</th>
                                <th class="px-5 py-3.5 font-bold text-center">Rejected</th>
                                <th class="px-5 py-3.5 font-bold">Alasan Terbanyak</th>
                                <th class="px-5 py-3.5 font-bold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($workerRows as $row)
                                <tr class="hover:bg-gray-50/70 transition-colors">
                                    <td class="px-5 py-3.5">
                                        <div class="font-semibold text-gray-900">{{ $row->atlas_email }}</div>
                                        <div class="text-[11px] text-gray-400">{{ $row->rejected_tasks }} task ditolak dari {{ $row->total_tasks }} task</div>
                                    </td>
                                    <td class="px-5 py-3.5 text-center font-semibold text-gray-800 tabular-nums whitespace-nowrap">{{ $fmtMin($row->worked_minutes) }}</td>
                                    <td class="px-5 py-3.5 text-center tabular-nums whitespace-nowrap">
                                        <div class="font-semibold text-emerald-700">{{ $fmtMin($row->approved_minutes) }}</div>
                                        <div class="text-[10px] text-gray-400">{{ $row->approved_percent }}% approved</div>
                                    </td>
                                    <td class="px-5 py-3.5 text-center text-amber-700 font-medium tabular-nums whitespace-nowrap">{{ $fmtMin($row->review_minutes) }}</td>
                                    <td class="px-5 py-3.5 text-center tabular-nums whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                            {{ $fmtMin($row->rejected_minutes) }} ({{ $row->rejected_percent }}%)
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-gray-100 text-gray-700">
                                            {{ $row->main_reason }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                        <a href="{{ route('rejections.index', array_filter(['period' => $periodKey, 'start_date' => $periodKey === 'custom' ? $startDate : null, 'end_date' => $periodKey === 'custom' ? $endDate : null, 'source' => $source !== '' ? $source : null, 'reason' => $selectedReason !== '' ? $selectedReason : null, 'search' => $row->atlas_email, 'tab' => 'tasks'])) }}"
                                           class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold text-indigo-600 bg-indigo-50 hover:bg-indigo-100 transition">
                                            Lihat Task
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-5 py-10 text-center text-sm text-gray-400">Tidak ada akun dengan rejection pada filter ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($workerRows->hasPages())
                    <div class="px-5 py-4 border-t border-gray-100">
                        {{ $workerRows->links() }}
                    </div>
                @endif
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-gray-600">
                        <thead class="bg-gray-50 text-[11px] uppercase text-gray-500 border-b border-gray-100">
                            <tr>
                                <th class="px-5 py-3.5 font-bold">Tanggal</th>
                                <th class="px-5 py-3.5 font-bold">Worker (Email)</th>
                                <th class="px-5 py-3.5 font-bold">Task</th>
                                <th class="px-5 py-3.5 font-bold text-center">Total Durasi</th>
                                <th class="px-5 py-3.5 font-bold text-center">Ditolak</th>
                                <th class="px-5 py-3.5 font-bold">Alasan Penolakan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($taskRows as $task)
                                @php
                                    $reasonTags = $task->rejectionReasonLabels();
                                    $hasExplicitReason = $reasonTags !== ['Tidak Ada Keterangan'];
                                    $accountFallbackReason = ! $hasExplicitReason
                                        ? ($workerMainReason[$task->atlas_worker_id]['reason'] ?? null)
                                        : null;
                                    if ($accountFallbackReason === 'Tidak Ada Keterangan') {
                                        $accountFallbackReason = null;
                                    }
                                @endphp
                                <tr class="hover:bg-gray-50/70 transition-colors">
                                    <td class="px-5 py-3.5 whitespace-nowrap font-semibold text-gray-900">
                                        {{ \Carbon\Carbon::parse($task->task_date)->format('d M Y') }}
                                    </td>
                                    <td class="px-5 py-3.5 font-medium text-gray-900">{{ $task->atlasWorker->atlas_email ?? '-' }}</td>
                                    <td class="px-5 py-3.5">
                                        <div class="font-semibold text-gray-800">{{ $task->task_name }}</div>
                                        @if($task->notes || $task->source_status)
                                            <div class="flex flex-wrap items-center gap-2 mt-0.5 text-[11px]">
                                                @if($task->notes)
                                                    <span class="text-amber-700">{{ $task->notes }}</span>
                                                @endif
                                                @if($task->source_status)
                                                    <span class="px-1.5 py-0.5 rounded bg-gray-100 text-gray-500 font-medium">Status: {{ $task->source_status }}</span>
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-center font-semibold text-gray-700 tabular-nums whitespace-nowrap">{{ number_format($task->worked_minutes, 1) }} m</td>
                                    <td class="px-5 py-3.5 text-center tabular-nums whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                            {{ number_format($task->rejected_minutes, 1) }} m
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            @if($hasExplicitReason)
                                                @foreach($reasonTags as $tag)
                                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-rose-50 text-rose-700">
                                                        {{ $tag }}
                                                    </span>
                                                @endforeach
                                            @elseif($accountFallbackReason)
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200" title="Alasan utama dari ringkasan AutoQA/QC akun di 1618 untuk periode ini">
                                                    {{ $accountFallbackReason }}
                                                    <span class="text-[10px] font-normal text-amber-600">(Akun 1618)</span>
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-gray-100 text-gray-500">
                                                    Tidak Ada Keterangan
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-10 text-center text-sm text-gray-400">Tidak ada task dengan durasi ditolak pada filter ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($taskRows->hasPages())
                    <div class="px-5 py-4 border-t border-gray-100">
                        {{ $taskRows->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
</x-app-layout>
