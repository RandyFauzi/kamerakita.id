<x-app-layout>
    <x-slot name="title">Pop-up Informasi</x-slot>

    <div class="max-w-6xl mx-auto py-4 sm:py-6 space-y-6">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Pop-up Informasi</h1>
                <p class="mt-1 text-sm text-slate-500">Atur pengumuman dinamis yang muncul saat akun masuk atau membuka dashboard.</p>
            </div>
            <a
                href="{{ route('admin.announcements.create') }}"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-sm font-bold text-white shadow-sm transition-colors"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Buat Pop-up Baru
            </a>
        </div>

        @if(session('success'))
            <div class="p-4 bg-emerald-50 rounded-xl border border-emerald-200 flex items-center gap-3">
                <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div class="text-sm font-medium text-emerald-800">{{ session('success') }}</div>
            </div>
        @endif

        <!-- Status Filters -->
        <div class="flex flex-wrap items-center gap-2">
            @php
                $filters = [
                    '' => 'Semua',
                    'active' => 'Aktif Sekarang',
                    'scheduled' => 'Terjadwal',
                    'inactive' => 'Nonaktif',
                    'ended' => 'Berakhir',
                ];
            @endphp
            @foreach($filters as $key => $label)
                <a
                    href="{{ route('admin.announcements.index', $key !== '' ? ['status' => $key] : []) }}"
                    class="px-3.5 py-1.5 rounded-full text-xs font-bold border transition-colors {{ $statusFilter === $key ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}"
                >
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <!-- List -->
        @if($announcements->isEmpty())
            <div class="bg-white rounded-2xl border border-slate-200/80 p-12 text-center shadow-sm">
                <div class="mx-auto w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" />
                    </svg>
                </div>
                <h3 class="mt-4 text-base font-bold text-slate-900">Belum ada pop-up informasi</h3>
                <p class="mt-1 text-sm text-slate-500">Buat pop-up pertama untuk menyampaikan informasi penting ke akun tertentu atau semua pengguna.</p>
                <a
                    href="{{ route('admin.announcements.create') }}"
                    class="mt-5 inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-sm font-bold text-white transition-colors"
                >
                    Buat Pop-up Sekarang
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 gap-4">
                @foreach($announcements as $item)
                    @php
                        $status = $item->statusMeta();
                        $freqLabel = $frequencies[$item->frequency]['label'] ?? $item->frequency;
                        $typeLabel = $types[$item->type] ?? $item->type;
                    @endphp
                    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm hover:shadow-md transition-shadow flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="flex items-start gap-4 min-w-0">
                            @if($item->image_path)
                                <img
                                    src="{{ route('announcements.image', $item) }}"
                                    alt="{{ $item->title }}"
                                    class="w-20 h-20 rounded-xl object-cover border border-slate-200 shrink-0"
                                >
                            @else
                                <div class="w-14 h-14 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-center text-slate-400 shrink-0">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" />
                                    </svg>
                                </div>
                            @endif

                            <div class="min-w-0 space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $status['class'] }}">
                                        {{ $status['label'] }}
                                    </span>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 text-slate-700">
                                        {{ $typeLabel }}
                                    </span>
                                    @if(($item->condition_type ?? 'none') !== 'none')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold bg-amber-50 text-amber-700">
                                            {{ $conditions[$item->condition_type] ?? $item->condition_type }}
                                        </span>
                                    @endif
                                    @if($item->priority > 0)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold bg-indigo-50 text-indigo-700">
                                            Prioritas {{ $item->priority }}
                                        </span>
                                    @endif
                                </div>

                                <h2 class="text-base font-bold text-slate-900 truncate">{{ $item->title }}</h2>

                                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500">
                                    <span>Aturan: <strong class="text-slate-700">{{ $freqLabel }}</strong></span>
                                    <span>
                                        Target:
                                        <strong class="text-slate-700">
                                            {{ collect($item->target_roles)->map(fn ($r) => $roleOptions[$r] ?? $r)->implode(', ') }}
                                        </strong>
                                    </span>
                                    <span>Ditutup oleh: <strong class="text-slate-700">{{ $item->dismissals_count }} akun</strong></span>
                                </div>

                                @if($item->starts_at || $item->ends_at)
                                    <p class="text-xs text-slate-400">
                                        Jadwal:
                                        {{ $item->starts_at ? $item->starts_at->format('d M Y H:i') : 'Segera' }}
                                        —
                                        {{ $item->ends_at ? $item->ends_at->format('d M Y H:i') : 'Tanpa batas' }}
                                    </p>
                                @endif
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0 self-end md:self-center">
                            <form action="{{ route('admin.announcements.toggle', $item) }}" method="POST">
                                @csrf
                                <button
                                    type="submit"
                                    class="px-3 py-1.5 rounded-xl text-xs font-bold border transition-colors {{ $item->is_active ? 'border-amber-200 bg-amber-50 text-amber-700 hover:bg-amber-100' : 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}"
                                >
                                    {{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>

                            <a
                                href="{{ route('admin.announcements.edit', $item) }}"
                                class="px-3 py-1.5 rounded-xl text-xs font-bold border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 transition-colors"
                            >
                                Edit
                            </a>

                            <form
                                action="{{ route('admin.announcements.destroy', $item) }}"
                                method="POST"
                                onsubmit="return confirm('Yakin ingin menghapus pop-up ini?');"
                            >
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    class="px-3 py-1.5 rounded-xl text-xs font-bold border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 transition-colors"
                                >
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="pt-2">
                {{ $announcements->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
