@php
    $announcement = Auth::check()
        ? app(\App\Services\AnnouncementService::class)->getActiveForUser(Auth::user(), session()->getId())
        : null;
@endphp

@if($announcement)
@php
    $theme = match ($announcement->type) {
        'success' => [
            'badge' => 'bg-emerald-100 text-emerald-800',
            'iconWrap' => 'bg-emerald-50 border-emerald-200 text-emerald-600',
            'cta' => 'bg-emerald-600 hover:bg-emerald-700',
            'defaultBadge' => 'Pembaruan',
        ],
        'warning' => [
            'badge' => 'bg-amber-100 text-amber-800',
            'iconWrap' => 'bg-amber-50 border-amber-200 text-amber-600',
            'cta' => 'bg-amber-600 hover:bg-amber-700',
            'defaultBadge' => 'Perhatian',
        ],
        'urgent' => [
            'badge' => 'bg-rose-100 text-rose-800',
            'iconWrap' => 'bg-rose-50 border-rose-200 text-rose-600',
            'cta' => 'bg-rose-600 hover:bg-rose-700',
            'defaultBadge' => 'Penting',
        ],
        default => [
            'badge' => 'bg-blue-100 text-blue-800',
            'iconWrap' => 'bg-blue-50 border-blue-200 text-blue-600',
            'cta' => 'bg-blue-600 hover:bg-blue-700',
            'defaultBadge' => 'Informasi',
        ],
    };
@endphp

<div
    x-data="{
        open: true,
        dismissed: false,
        dismiss() {
            if (this.dismissed) {
                this.open = false;
                return;
            }
            this.dismissed = true;
            this.open = false;
            fetch('{{ route('announcements.dismiss', $announcement) }}', {
                method: 'POST',
                keepalive: true,
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            }).catch(() => {});
        }
    }"
    x-show="open"
    x-on:keydown.escape.window="dismiss()"
    x-cloak
    role="dialog"
    aria-modal="true"
    aria-labelledby="system-announcement-title"
    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/55 backdrop-blur-sm"
>
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        @click.outside="dismiss()"
        class="relative w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl border border-slate-100"
    >
        <button
            type="button"
            @click="dismiss()"
            aria-label="Tutup informasi"
            class="absolute top-3.5 right-3.5 z-10 rounded-full p-1.5 bg-white/90 text-slate-500 hover:bg-slate-100 hover:text-slate-700 shadow-sm transition-colors"
        >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>

        @if($announcement->image_path)
            <div class="w-full bg-slate-100 border-b border-slate-100">
                <img
                    src="{{ route('announcements.image', $announcement) }}"
                    alt="{{ $announcement->title }}"
                    class="w-full max-h-60 object-cover"
                    loading="eager"
                >
            </div>
        @endif

        <div class="p-6">
            <div class="flex items-start gap-3.5">
                @if(! $announcement->image_path)
                    <div class="shrink-0 w-11 h-11 rounded-xl border flex items-center justify-center {{ $theme['iconWrap'] }}">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" />
                        </svg>
                    </div>
                @endif

                <div class="min-w-0 flex-1 pr-6">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-bold uppercase tracking-wide {{ $theme['badge'] }}">
                        {{ $announcement->badge_label ?: $theme['defaultBadge'] }}
                    </span>
                    <h3 id="system-announcement-title" class="mt-2 text-lg font-extrabold text-slate-900 leading-snug">
                        {{ $announcement->title }}
                    </h3>
                </div>
            </div>

            <div class="mt-3 text-sm text-slate-600 leading-relaxed max-h-60 overflow-y-auto space-y-2 [&_a]:text-blue-600 [&_a]:underline [&_ul]:list-disc [&_ul]:pl-5 [&_ol]:list-decimal [&_ol]:pl-5">
                {!! $announcement->sanitizedBody() !!}
            </div>

            <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
                <button
                    type="button"
                    @click="dismiss()"
                    class="w-full sm:w-auto px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-semibold text-slate-600 hover:bg-slate-50 transition-colors"
                >
                    {{ $announcement->cta_url ? 'Tutup' : 'Mengerti' }}
                </button>

                @if($announcement->cta_url)
                    @php
                        $resolvedCtaUrl = \Illuminate\Support\Str::startsWith($announcement->cta_url, ['http://', 'https://'])
                            ? $announcement->cta_url
                            : url($announcement->cta_url);
                    @endphp
                    <a
                        href="{{ $resolvedCtaUrl }}"
                        @click="dismiss()"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl text-sm font-bold text-white shadow-sm transition-colors {{ $theme['cta'] }}"
                    >
                        {{ $announcement->cta_label ?: 'Lihat Detail' }}
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                        </svg>
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>
@endif
