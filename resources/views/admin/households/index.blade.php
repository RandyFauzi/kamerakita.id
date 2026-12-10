<x-app-layout>
    <x-slot name="title">{{ __('households.page_title') }}</x-slot>

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />

    <div
        class="max-w-7xl mx-auto py-4 sm:py-6 space-y-6"
        x-data="{
            editOpen: false,
            editForm: { id: null, code: '', name: '', quota_hours: 50, notes: '', action: '' },
            openEdit(hh) {
                this.editForm = {
                    id: hh.id,
                    code: hh.code,
                    name: hh.name,
                    quota_hours: hh.quota_hours,
                    notes: hh.notes || '',
                    action: '{{ url('/admin/households') }}/' + hh.id
                };
                this.editOpen = true;
            },
            focusOnMap(hhId) {
                window.dispatchEvent(new CustomEvent('household-focus', { detail: hhId }));
                document.getElementById('household-gps-map')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }"
    >
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">{{ __('households.heading') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('households.subheading') }}</p>
            </div>
            <a
                href="{{ route('admin.households.export-csv', $filters) }}"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 shadow-sm transition-colors"
            >
                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                {{ __('households.export_csv') }}
            </a>
        </div>

        @if(session('success'))
            <div class="p-4 bg-emerald-50 rounded-xl border border-emerald-200 flex items-center gap-3">
                <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <div class="text-sm font-medium text-emerald-800">{{ session('success') }}</div>
            </div>
        @endif

        <!-- KPI Summary Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
            <a href="{{ route('admin.households.index') }}" class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm hover:border-blue-300 transition-colors">
                <div class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('households.kpi.total_households') }}</div>
                <div class="mt-1.5 text-2xl font-extrabold text-slate-900">{{ number_format($summary['total_households']) }}</div>
                <div class="mt-1 text-xs text-slate-500">{{ __('households.kpi.regions_count', ['count' => number_format($summary['total_regions'])]) }}</div>
            </a>

            <a href="{{ route('admin.households.index', ['status' => 'never_recorded']) }}" class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm hover:border-blue-300 transition-colors">
                <div class="text-xs font-bold uppercase tracking-wider text-blue-600">{{ __('households.kpi.never_recorded') }}</div>
                <div class="mt-1.5 text-2xl font-extrabold text-blue-700">{{ number_format($summary['never_recorded_count']) }}</div>
                <div class="mt-1 text-xs text-slate-500">{{ __('households.kpi.never_recorded_hint') }}</div>
            </a>

            <a href="{{ route('admin.households.index', ['status' => 'near_limit']) }}" class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm hover:border-amber-300 transition-colors">
                <div class="text-xs font-bold uppercase tracking-wider text-amber-600">{{ __('households.kpi.near_limit') }}</div>
                <div class="mt-1.5 text-2xl font-extrabold text-amber-700">{{ number_format($summary['near_limit_count']) }}</div>
                <div class="mt-1 text-xs text-slate-500">{{ __('households.kpi.near_limit_hint') }}</div>
            </a>

            <a href="{{ route('admin.households.index', ['status' => 'quota_full']) }}" class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm hover:border-rose-300 transition-colors">
                <div class="text-xs font-bold uppercase tracking-wider text-rose-600">{{ __('households.kpi.quota_full') }}</div>
                <div class="mt-1.5 text-2xl font-extrabold text-rose-700">{{ number_format($summary['quota_full_count']) }}</div>
                <div class="mt-1 text-xs text-slate-500">{{ __('households.kpi.quota_full_hint') }}</div>
            </a>

            <div class="col-span-2 lg:col-span-1 bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-emerald-600">{{ __('households.kpi.total_remaining') }}</div>
                <div class="mt-1.5 text-2xl font-extrabold text-emerald-700">{{ number_format($summary['total_remaining_hours'], 1) }} {{ __('households.map.hour_short') }}</div>
                <div class="mt-1 text-xs text-slate-500">{{ __('households.kpi.total_used', ['hours' => number_format($summary['total_approved_hours'], 1)]) }}</div>
            </div>
        </div>

        <!-- Interactive GPS Map -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2 text-sm font-bold text-slate-800">
                    <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
                    <span>{{ __('households.map.title') }}</span>
                </div>
                <div class="flex flex-wrap items-center gap-3 text-[11px] font-bold">
                    <span class="inline-flex items-center gap-1.5 text-blue-700"><span class="w-2.5 h-2.5 rounded-full bg-blue-500"></span>{{ __('households.map.legend_never_recorded') }}</span>
                    <span class="inline-flex items-center gap-1.5 text-emerald-700"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>{{ __('households.map.legend_active') }}</span>
                    <span class="inline-flex items-center gap-1.5 text-amber-700"><span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>{{ __('households.map.legend_near_limit') }}</span>
                    <span class="inline-flex items-center gap-1.5 text-rose-700"><span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span>{{ __('households.map.legend_quota_full') }}</span>
                </div>
            </div>
            <div id="household-gps-map" class="w-full h-[380px] sm:h-[440px] bg-slate-100 z-0"></div>
        </div>

        <!-- Filters -->
        <form method="GET" action="{{ route('admin.households.index') }}" class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <input
                type="text"
                name="search"
                value="{{ $filters['search'] }}"
                placeholder="{{ __('households.filters.search_placeholder') }}"
                class="rounded-xl border-slate-200 text-xs focus:border-blue-500 focus:ring-blue-500"
            >
            <select name="status" class="rounded-xl border-slate-200 text-xs focus:border-blue-500 focus:ring-blue-500">
                <option value="">{{ __('households.filters.all_status') }}</option>
                <option value="never_recorded" @selected($filters['status'] === 'never_recorded')>{{ __('households.filters.status_never_recorded') }}</option>
                <option value="active" @selected($filters['status'] === 'active')>{{ __('households.filters.status_active') }}</option>
                <option value="near_limit" @selected($filters['status'] === 'near_limit')>{{ __('households.filters.status_near_limit') }}</option>
                <option value="quota_full" @selected($filters['status'] === 'quota_full')>{{ __('households.filters.status_quota_full') }}</option>
            </select>
            <select name="province" class="rounded-xl border-slate-200 text-xs focus:border-blue-500 focus:ring-blue-500">
                <option value="">{{ __('households.filters.all_provinces') }}</option>
                @foreach($provinces as $prov)
                    <option value="{{ $prov }}" @selected($filters['province'] === $prov)>{{ $prov }}</option>
                @endforeach
            </select>
            <select name="city" class="rounded-xl border-slate-200 text-xs focus:border-blue-500 focus:ring-blue-500">
                <option value="">{{ __('households.filters.all_cities') }}</option>
                @foreach($cities as $c)
                    <option value="{{ $c }}" @selected($filters['city'] === $c)>{{ $c }}</option>
                @endforeach
            </select>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold hover:bg-slate-800">{{ __('households.filters.filter_btn') }}</button>
                <a href="{{ route('admin.households.index') }}" class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">{{ __('households.filters.reset_btn') }}</a>
            </div>
        </form>

        <!-- Data Table -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs text-slate-500 uppercase bg-slate-50 border-b border-slate-100">
                        <tr>
                            <th class="px-5 py-3.5 font-bold">{{ __('households.table.col_household') }}</th>
                            <th class="px-5 py-3.5 font-bold">{{ __('households.table.col_workers') }}</th>
                            <th class="px-5 py-3.5 font-bold">{{ __('households.table.col_quota') }}</th>
                            <th class="px-5 py-3.5 font-bold">{{ __('households.table.col_status') }}</th>
                            <th class="px-5 py-3.5 font-bold text-right">{{ __('households.table.col_actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($households as $hh)
                            @php
                                $badgeClass = match ($hh['status']) {
                                    'never_recorded' => 'bg-blue-50 text-blue-700 border-blue-200',
                                    'quota_full' => 'bg-rose-50 text-rose-700 border-rose-200',
                                    'near_limit' => 'bg-amber-50 text-amber-700 border-amber-200',
                                    default => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                };
                                $barColor = match ($hh['status']) {
                                    'quota_full' => 'bg-rose-500',
                                    'near_limit' => 'bg-amber-500',
                                    default => 'bg-emerald-500',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-4 align-top">
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 rounded-md text-[11px] font-mono font-bold bg-slate-100 text-slate-700">{{ $hh['code'] }}</span>
                                        <span class="font-bold text-slate-900">{{ $hh['city'] }}, {{ $hh['province'] }}</span>
                                    </div>
                                    <div class="text-xs font-semibold text-slate-700 mt-1">{{ $hh['name'] }}</div>
                                    <div class="text-xs text-slate-500 mt-0.5 max-w-xs">{{ $hh['address'] }}</div>
                                    <div class="text-[11px] font-mono text-slate-400 mt-1">
                                        GPS: {{ number_format($hh['latitude'], 5) }}, {{ number_format($hh['longitude'], 5) }}
                                    </div>
                                </td>

                                <td class="px-5 py-4 align-top">
                                    <div class="space-y-1.5">
                                        @forelse($hh['workers'] as $w)
                                            <div class="text-xs flex items-center justify-between gap-3 bg-slate-50 rounded-lg px-2.5 py-1.5 border border-slate-100">
                                                <div class="min-w-0">
                                                    <div class="font-bold text-slate-800 truncate">{{ $w['name'] }}</div>
                                                    <div class="text-[11px] text-slate-400 truncate">{{ $w['email'] }}</div>
                                                </div>
                                                <span class="shrink-0 font-mono text-[11px] font-bold {{ $w['has_atlas'] ? 'text-emerald-700' : 'text-blue-600' }}">
                                                    {{ $w['approved_hours'] }}{{ __('households.map.hour_short') }}
                                                </span>
                                            </div>
                                        @empty
                                            <span class="text-xs text-slate-400 italic">{{ __('households.table.no_workers') }}</span>
                                        @endforelse
                                    </div>
                                </td>

                                <td class="px-5 py-4 align-top min-w-[200px]">
                                    <div class="flex items-baseline justify-between text-xs font-bold">
                                        <span class="text-slate-900">{{ __('households.table.hours_of', ['approved' => $hh['approved_hours'], 'quota' => $hh['quota_hours']]) }}</span>
                                        <span class="{{ $hh['remaining_hours'] <= 0 ? 'text-rose-600' : 'text-emerald-700' }}">
                                            {{ __('households.table.remaining_short', ['hours' => $hh['remaining_hours']]) }}
                                        </span>
                                    </div>
                                    <div class="mt-1.5 w-full h-2 rounded-full bg-slate-100 overflow-hidden">
                                        <div class="h-full rounded-full {{ $barColor }}" style="width: {{ $hh['progress_percent'] }}%"></div>
                                    </div>
                                    @if($hh['pending_hours'] > 0)
                                        <div class="text-[11px] text-slate-400 mt-1">{{ __('households.table.pending_hours', ['hours' => $hh['pending_hours']]) }}</div>
                                    @endif
                                </td>

                                <td class="px-5 py-4 align-top whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold border {{ $badgeClass }}">
                                        {{ $hh['status_label'] }}
                                    </span>
                                </td>

                                <td class="px-5 py-4 align-top whitespace-nowrap text-right space-x-1.5">
                                    <button
                                        type="button"
                                        @click="focusOnMap({{ $hh['id'] }})"
                                        class="px-3 py-1.5 rounded-xl border border-blue-200 bg-blue-50 text-blue-700 text-xs font-bold hover:bg-blue-100"
                                    >
                                        {{ __('households.table.view_on_map') }}
                                    </button>
                                    <button
                                        type="button"
                                        @click='openEdit(@json($hh))'
                                        class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white text-slate-700 text-xs font-bold hover:bg-slate-50"
                                    >
                                        {{ __('households.table.edit_quota') }}
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center text-sm text-slate-500">
                                    {{ __('households.table.empty') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Edit Quota Modal -->
        <div x-show="editOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm">
            <div @click.outside="editOpen = false" class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-md p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-extrabold text-slate-900">{{ __('households.modal.title') }} <span x-text="editForm.code"></span></h2>
                    <button type="button" @click="editOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">&times;</button>
                </div>
                <form :action="editForm.action" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">{{ __('households.modal.name_label') }}</label>
                        <input type="text" name="name" x-model="editForm.name" required class="w-full rounded-xl border-slate-200 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">{{ __('households.modal.quota_label') }}</label>
                        <input type="number" step="0.5" min="1" max="1000" name="quota_hours" x-model="editForm.quota_hours" required class="w-full rounded-xl border-slate-200 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">{{ __('households.modal.notes_label') }}</label>
                        <textarea name="notes" rows="2" x-model="editForm.notes" class="w-full rounded-xl border-slate-200 text-sm"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="editOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">{{ __('households.modal.cancel') }}</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-xs font-bold hover:bg-blue-700">{{ __('households.modal.save') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const mapEl = document.getElementById('household-gps-map');
            if (!mapEl || typeof L === 'undefined') return;

            const households = @json($households->values());
            @php
                $mapI18n = [
                    'approved' => __('households.map.popup_approved'),
                    'remaining' => __('households.map.popup_remaining'),
                    'hourShort' => __('households.map.hour_short'),
                    'hourWord' => __('households.map.hour_word'),
                    'accountsLabel' => __('households.map.popup_accounts', ['count' => '__COUNT__']),
                ];
            @endphp
            const i18n = @json($mapI18n);

            const defaultCenter = households.length > 0
                ? [households[0].latitude, households[0].longitude]
                : [-2.5489, 118.0149]; // Indonesia center

            const map = L.map(mapEl).setView(defaultCenter, households.length > 0 ? 11 : 5);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            const colorByStatus = {
                never_recorded: '#3b82f6',
                active: '#10b981',
                near_limit: '#f59e0b',
                quota_full: '#ef4444'
            };

            const markersById = {};
            const bounds = [];

            households.forEach((hh) => {
                const color = colorByStatus[hh.status] || '#3b82f6';
                const marker = L.circleMarker([hh.latitude, hh.longitude], {
                    radius: 9,
                    fillColor: color,
                    color: '#ffffff',
                    weight: 2,
                    opacity: 1,
                    fillOpacity: 0.92
                }).addTo(map);

                // 15m Household radius ring
                L.circle([hh.latitude, hh.longitude], {
                    radius: 15,
                    color: color,
                    weight: 1,
                    fillOpacity: 0.15
                }).addTo(map);

                const workersHtml = (hh.workers || []).map((w) =>
                    `<div style="font-size:11px;margin-top:2px;">• <b>${w.name}</b> (${w.approved_hours}${i18n.hourShort})</div>`
                ).join('');

                const accountsHeading = i18n.accountsLabel.replace('__COUNT__', hh.workers_count);

                marker.bindPopup(`
                    <div style="min-width:210px;font-family:Inter,sans-serif;">
                        <div style="font-size:10px;font-weight:800;color:${color};text-transform:uppercase;">${hh.status_label}</div>
                        <div style="font-size:13px;font-weight:800;margin-top:2px;">${hh.code} — ${hh.city}, ${hh.province}</div>
                        <div style="font-size:11px;color:#475569;margin-top:2px;">${hh.address}</div>
                        <div style="margin-top:6px;padding-top:6px;border-top:1px solid #e2e8f0;font-size:12px;">
                            <b>${i18n.approved}</b> ${hh.approved_hours} / ${hh.quota_hours} ${i18n.hourWord}<br>
                            <b>${i18n.remaining}</b> <span style="color:#059669;font-weight:700;">${hh.remaining_hours} ${i18n.hourWord}</span>
                        </div>
                        ${workersHtml ? `<div style="margin-top:6px;padding-top:6px;border-top:1px solid #e2e8f0;"><b>${accountsHeading}</b>${workersHtml}</div>` : ''}
                    </div>
                `);

                markersById[hh.id] = marker;
                bounds.push([hh.latitude, hh.longitude]);
            });

            if (bounds.length > 1) {
                map.fitBounds(bounds, { padding: [36, 36] });
            }

            window.addEventListener('household-focus', (e) => {
                const m = markersById[e.detail];
                if (!m) return;
                map.flyTo(m.getLatLng(), 17, { duration: 0.8 });
                m.openPopup();
            });
        });
    </script>
</x-app-layout>
