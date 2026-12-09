<x-app-layout>
    <x-slot name="title">Branding Landing Page</x-slot>

    <div
        class="max-w-6xl mx-auto py-4 sm:py-6 space-y-6"
        x-data="{
            tab: (['videos', 'photos', 'settings'].includes(window.location.hash.replace('#', '')) ? window.location.hash.replace('#', '') : 'videos'),
            setTab(t) { this.tab = t; history.replaceState(null, '', '#' + t); }
        }"
    >
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Branding Landing Page</h1>
                <p class="mt-1 text-sm text-slate-500">Kelola Foto Carousel dan Video Highlight di bawah section Testimony secara dinamis.</p>
            </div>
            <a
                href="{{ url('/#showcase') }}"
                target="_blank"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 shadow-sm transition-colors"
            >
                <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                </svg>
                Lihat di Landing Page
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

        @if($errors->any())
            <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-sm text-rose-800 space-y-1">
                <p class="font-bold">Periksa kembali input berikut:</p>
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Tabs -->
        <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-3">
            <button
                type="button"
                @click="setTab('videos')"
                :class="tab === 'videos' ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50'"
                class="px-4 py-2 rounded-xl text-xs font-bold transition-colors flex items-center gap-2"
            >
                <span>Video Highlight</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px]" :class="tab === 'videos' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700'">{{ $videos->count() }}</span>
            </button>
            <button
                type="button"
                @click="setTab('photos')"
                :class="tab === 'photos' ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50'"
                class="px-4 py-2 rounded-xl text-xs font-bold transition-colors flex items-center gap-2"
            >
                <span>Foto Carousel</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px]" :class="tab === 'photos' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700'">{{ $photos->count() }}</span>
            </button>
            <button
                type="button"
                @click="setTab('settings')"
                :class="tab === 'settings' ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50'"
                class="px-4 py-2 rounded-xl text-xs font-bold transition-colors"
            >
                Header &amp; Pengaturan Section
            </button>
        </div>

        <!-- TAB 1: VIDEO HIGHLIGHT -->
        <div x-show="tab === 'videos'" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <form
                action="{{ route('admin.branding.media.store') }}"
                method="POST"
                enctype="multipart/form-data"
                x-data="mediaUploader('#videos')"
                @submit.prevent="submit($el)"
                class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-4"
            >
                @csrf
                <input type="hidden" name="media_type" value="video">

                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-extrabold uppercase tracking-wider text-slate-700">Tambah Video Highlight</h2>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700">Dihighlight</span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Judul Video</label>
                    <input type="text" name="title" maxlength="255" placeholder="Contoh: Cerita Kontributor — Cuan dari Rumah" class="w-full rounded-xl border-slate-200 text-sm focus:border-blue-500 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama / Role Kontributor <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input type="text" name="author_name" maxlength="120" placeholder="Contoh: Irfan Tamami • Kontributor" class="w-full rounded-xl border-slate-200 text-sm focus:border-blue-500 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Upload File Video <span class="font-normal text-slate-400">(MP4/WebM/MOV, maks 50MB • Chunked Upload)</span></label>
                    <input type="file" class="kk-filepond-video" data-target-hidden="uploaded_video_id" accept="video/mp4,video/webm,video/quicktime">
                    <input type="hidden" name="uploaded_video_id" x-model="uploadedVideoId">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Atau Link Video <span class="font-normal text-slate-400">(YouTube / Shorts / URL MP4)</span></label>
                    <input type="url" name="external_url" maxlength="500" placeholder="https://www.youtube.com/watch?v=..." class="w-full rounded-xl border-slate-200 text-sm focus:border-blue-500 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Poster / Thumbnail Video <span class="font-normal text-slate-400">(opsional, di-optimize otomatis)</span></label>
                    <input type="file" class="kk-filepond-image" data-target-hidden="uploaded_thumbnail_id" accept="image/*">
                    <input type="hidden" name="uploaded_thumbnail_id" x-model="uploadedThumbnailId">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Urutan Tampil</label>
                        <input type="number" name="sort_order" value="0" class="w-full rounded-xl border-slate-200 text-sm">
                    </div>
                    <div class="flex items-end pb-2">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="is_featured" value="1" class="rounded border-slate-300 text-blue-600">
                            <span class="text-xs font-bold text-slate-700">Jadikan Highlight Utama</span>
                        </label>
                    </div>
                </div>

                <!-- Upload Progress & Status -->
                <div x-show="uploading || statusMessage" x-cloak class="rounded-xl border p-3.5 space-y-2" :class="errorMessage ? 'bg-rose-50 border-rose-200' : (successMessage ? 'bg-emerald-50 border-emerald-200' : 'bg-blue-50/70 border-blue-200')">
                    <div class="flex items-center justify-between text-xs font-bold" :class="errorMessage ? 'text-rose-800' : (successMessage ? 'text-emerald-800' : 'text-blue-800')">
                        <span x-text="statusMessage"></span>
                        <span x-show="uploading" x-text="progress + '%'"></span>
                    </div>
                    <div x-show="uploading || successMessage" class="w-full h-2 rounded-full bg-white/80 overflow-hidden border border-blue-100">
                        <div
                            class="h-full rounded-full transition-all duration-200"
                            :class="successMessage ? 'bg-emerald-500' : (progress >= 100 ? 'bg-indigo-600 animate-pulse' : 'bg-blue-600')"
                            :style="`width: ${progress}%`"
                        ></div>
                    </div>
                    <div x-show="uploading && totalBytes > 0" class="text-[11px] text-blue-700 font-medium" x-text="`${formatMb(loadedBytes)} / ${formatMb(totalBytes)}`"></div>
                </div>

                <button
                    type="submit"
                    :disabled="uploading || !!successMessage"
                    class="w-full py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:opacity-60 disabled:cursor-not-allowed text-sm font-bold text-white shadow-sm transition-colors flex items-center justify-center gap-2"
                >
                    <svg x-show="uploading" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                    </svg>
                    <span x-text="uploading ? (progress >= 100 ? 'Memproses Video...' : `Mengunggah ${progress}%...`) : (successMessage ? 'Tersimpan!' : 'Simpan Video')"></span>
                </button>
            </form>

            <div class="lg:col-span-7 space-y-4">
                @forelse($videos as $video)
                    <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm space-y-3">
                        <div class="flex items-start justify-between gap-4">
                            <div class="flex items-start gap-3.5 min-w-0">
                                <div class="w-20 h-24 rounded-xl bg-slate-900 overflow-hidden shrink-0 flex items-center justify-center relative">
                                    @if($video->thumbnail_path)
                                        <img src="{{ route('landing-media.show', [$video, 'thumbnail']) }}" alt="" class="w-full h-full object-cover">
                                    @elseif($video->youtubeThumbnailUrl())
                                        <img src="{{ $video->youtubeThumbnailUrl() }}" alt="" class="w-full h-full object-cover">
                                    @else
                                        <svg class="w-8 h-8 text-white/60" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                    @endif
                                </div>
                                <div class="min-w-0 space-y-1">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @if($video->is_featured)
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">HIGHLIGHT UTAMA</span>
                                        @endif
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $video->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                            {{ $video->is_active ? 'Aktif' : 'Disembunyikan' }}
                                        </span>
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 text-slate-600">
                                            {{ $video->file_path ? 'Upload MP4' : 'Link Eksternal' }}
                                        </span>
                                    </div>
                                    <h3 class="text-sm font-bold text-slate-900 truncate">{{ $video->title ?: 'Video Tanpa Judul' }}</h3>
                                    @if($video->author_name)
                                        <p class="text-xs text-slate-500">{{ $video->author_name }}</p>
                                    @endif
                                    @if($video->external_url)
                                        <p class="text-[11px] text-blue-600 truncate">{{ $video->external_url }}</p>
                                    @endif
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <form action="{{ route('admin.branding.media.toggle', $video) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="px-3 py-1.5 rounded-xl text-xs font-bold border {{ $video->is_active ? 'border-amber-200 bg-amber-50 text-amber-700' : 'border-emerald-200 bg-emerald-50 text-emerald-700' }}">
                                        {{ $video->is_active ? 'Sembunyikan' : 'Tampilkan' }}
                                    </button>
                                </form>
                                <form action="{{ route('admin.branding.media.destroy', $video) }}" method="POST" onsubmit="return confirm('Hapus video ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 rounded-xl text-xs font-bold border border-rose-200 bg-rose-50 text-rose-700">Hapus</button>
                                </form>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="bg-white rounded-2xl border border-slate-200/80 p-10 text-center text-sm text-slate-500">
                        Belum ada Video Highlight. Tambahkan video di form sebelah kiri untuk mulai menampilkan highlight di landing page.
                    </div>
                @endforelse
            </div>
        </div>

        <!-- TAB 2: FOTO CAROUSEL -->
        <div x-show="tab === 'photos'" x-cloak class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <form
                action="{{ route('admin.branding.media.store') }}"
                method="POST"
                enctype="multipart/form-data"
                x-data="mediaUploader('#photos')"
                @submit.prevent="submit($el)"
                class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-4"
            >
                @csrf
                <input type="hidden" name="media_type" value="photo">

                <h2 class="text-sm font-extrabold uppercase tracking-wider text-slate-700">Tambah Foto Carousel</h2>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Upload Foto <span class="text-rose-500">*</span> <span class="font-normal text-slate-400">(otomatis di-optimize WebP)</span></label>
                    <input type="file" class="kk-filepond-image" data-target-hidden="uploaded_photo_id" accept="image/*">
                    <input type="hidden" name="uploaded_photo_id" x-model="uploadedPhotoId">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Judul Singkat <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input type="text" name="title" maxlength="255" placeholder="Contoh: Aktivitas Rekam Kontributor" class="w-full rounded-xl border-slate-200 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Caption <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input type="text" name="caption" maxlength="500" placeholder="Keterangan singkat di bawah foto..." class="w-full rounded-xl border-slate-200 text-sm">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Urutan Tampil</label>
                        <input type="number" name="sort_order" value="0" class="w-full rounded-xl border-slate-200 text-sm">
                    </div>
                    <div class="flex items-end pb-2">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="is_featured" value="1" class="rounded border-slate-300 text-blue-600">
                            <span class="text-xs font-bold text-slate-700">Foto Statis (Kanan, Non-Carousel)</span>
                        </label>
                    </div>
                </div>

                <!-- Upload Progress & Status -->
                <div x-show="uploading || statusMessage" x-cloak class="rounded-xl border p-3.5 space-y-2" :class="errorMessage ? 'bg-rose-50 border-rose-200' : (successMessage ? 'bg-emerald-50 border-emerald-200' : 'bg-blue-50/70 border-blue-200')">
                    <div class="flex items-center justify-between text-xs font-bold" :class="errorMessage ? 'text-rose-800' : (successMessage ? 'text-emerald-800' : 'text-blue-800')">
                        <span x-text="statusMessage"></span>
                        <span x-show="uploading" x-text="progress + '%'"></span>
                    </div>
                    <div x-show="uploading || successMessage" class="w-full h-2 rounded-full bg-white/80 overflow-hidden border border-blue-100">
                        <div
                            class="h-full rounded-full transition-all duration-200"
                            :class="successMessage ? 'bg-emerald-500' : (progress >= 100 ? 'bg-indigo-600 animate-pulse' : 'bg-blue-600')"
                            :style="`width: ${progress}%`"
                        ></div>
                    </div>
                    <div x-show="uploading && totalBytes > 0" class="text-[11px] text-blue-700 font-medium" x-text="`${formatMb(loadedBytes)} / ${formatMb(totalBytes)}`"></div>
                </div>

                <button
                    type="submit"
                    :disabled="uploading || !!successMessage"
                    class="w-full py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:opacity-60 disabled:cursor-not-allowed text-sm font-bold text-white shadow-sm transition-colors flex items-center justify-center gap-2"
                >
                    <svg x-show="uploading" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                    </svg>
                    <span x-text="uploading ? (progress >= 100 ? 'Mengoptimasi Foto...' : `Mengunggah ${progress}%...`) : (successMessage ? 'Tersimpan!' : 'Upload & Optimasi Foto')"></span>
                </button>
            </form>

            <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-4">
                @forelse($photos as $photo)
                    <div class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden shadow-sm flex flex-col">
                        <div class="aspect-video bg-slate-100 relative">
                            <img src="{{ route('landing-media.show', [$photo, 'file']) }}" alt="{{ $photo->title }}" class="w-full h-full object-cover">
                            <span class="absolute top-2 left-2 px-2 py-0.5 rounded-full text-[10px] font-bold {{ $photo->is_active ? 'bg-emerald-600 text-white' : 'bg-slate-700 text-white' }}">
                                {{ $photo->is_active ? 'Aktif' : 'Tersembunyi' }}
                            </span>
                            @if($photo->is_featured)
                                <span class="absolute top-2 right-2 px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-600 text-white">
                                    FOTO STATIS (KANAN)
                                </span>
                            @endif
                        </div>
                        <div class="p-4 flex-1 flex flex-col justify-between gap-3">
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 truncate">{{ $photo->title ?: 'Foto Carousel' }}</h3>
                                @if($photo->caption)
                                    <p class="text-xs text-slate-500 mt-0.5 line-clamp-2">{{ $photo->caption }}</p>
                                @endif
                            </div>
                            <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-100">
                                <form action="{{ route('admin.branding.media.toggle', $photo) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-1 rounded-lg text-xs font-bold border border-slate-200 text-slate-700 hover:bg-slate-50">
                                        {{ $photo->is_active ? 'Sembunyikan' : 'Tampilkan' }}
                                    </button>
                                </form>
                                <form action="{{ route('admin.branding.media.destroy', $photo) }}" method="POST" onsubmit="return confirm('Hapus foto ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 rounded-lg text-xs font-bold border border-rose-200 bg-rose-50 text-rose-700">Hapus</button>
                                </form>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="sm:col-span-2 bg-white rounded-2xl border border-slate-200/80 p-10 text-center text-sm text-slate-500">
                        Belum ada Foto Carousel. Upload foto di sebelah kiri untuk membuat slider galeri.
                    </div>
                @endforelse
            </div>
        </div>

        <!-- TAB 3: PENGATURAN HEADER SECTION -->
        <div x-show="tab === 'settings'" x-cloak>
            <form
                action="{{ route('admin.branding.settings.update') }}"
                method="POST"
                class="max-w-2xl bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-4"
            >
                @csrf
                @method('PUT')

                <label class="flex items-center justify-between p-4 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer">
                    <div>
                        <div class="text-sm font-bold text-slate-900">Tampilkan Section di Landing Page</div>
                        <div class="text-xs text-slate-500">Jika dinonaktifkan, section Foto Carousel &amp; Video Highlight tidak tampil di halaman depan.</div>
                    </div>
                    <input type="checkbox" name="is_enabled" value="1" class="h-5 w-5 rounded border-slate-300 text-blue-600" @checked(old('is_enabled', $setting->is_enabled))>
                </label>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Eyebrow (Label Atas)</label>
                    <input type="text" name="eyebrow" value="{{ old('eyebrow', $setting->eyebrow) }}" required maxlength="80" class="w-full rounded-xl border-slate-200 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Judul Utama Section</label>
                    <input type="text" name="title" value="{{ old('title', $setting->title) }}" required maxlength="255" class="w-full rounded-xl border-slate-200 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Deskripsi Singkat</label>
                    <textarea name="subtitle" rows="3" maxlength="1000" class="w-full rounded-xl border-slate-200 text-sm">{{ old('subtitle', $setting->subtitle) }}</textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Teks Tombol CTA</label>
                        <input type="text" name="cta_label" value="{{ old('cta_label', $setting->cta_label) }}" maxlength="80" class="w-full rounded-xl border-slate-200 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Link Tujuan CTA</label>
                        <input type="text" name="cta_url" value="{{ old('cta_url', $setting->cta_url) }}" maxlength="255" class="w-full rounded-xl border-slate-200 text-sm">
                    </div>
                </div>

                <div class="pt-2 flex justify-end">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-sm font-bold text-white shadow-sm transition-colors">
                        Simpan Pengaturan Section
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (!window.FilePond) return;

            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const serverConfig = {
                process: {
                    url: '{{ route("admin.branding.upload.process") }}',
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf }
                },
                patch: {
                    url: '{{ route("admin.branding.upload.process") }}?patch=',
                    method: 'PATCH',
                    headers: { 'X-CSRF-TOKEN': csrf }
                },
                revert: {
                    url: '{{ route("admin.branding.upload.revert") }}',
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': csrf }
                }
            };

            const attachPond = (el, options) => {
                const form = el.closest('form');
                const hiddenName = el.dataset.targetHidden;
                const pond = window.FilePond.create(el, {
                    credits: false,
                    server: serverConfig,
                    chunkUploads: true,
                    chunkSize: 2000000, // 2MB per chunk (anti-timeout & anti-413 di Hostinger/Cloudflare)
                    chunkForce: false,
                    chunkRetryDelays: [500, 1500, 3000],
                    maxParallelUploads: 2,
                    ...options,
                    onaddfilestart: () => {
                        form?.dispatchEvent(new CustomEvent('pond-busy', { detail: true }));
                    },
                    onprocessfile: (error, file) => {
                        form?.dispatchEvent(new CustomEvent('pond-busy', { detail: false }));
                        if (!error && hiddenName) {
                            const hiddenInput = form.querySelector(`input[name="${hiddenName}"]`);
                            if (hiddenInput) {
                                hiddenInput.value = file.serverId || '';
                                hiddenInput.dispatchEvent(new Event('input'));
                            }
                        }
                    },
                    onremovefile: () => {
                        form?.dispatchEvent(new CustomEvent('pond-busy', { detail: false }));
                        if (hiddenName) {
                            const hiddenInput = form.querySelector(`input[name="${hiddenName}"]`);
                            if (hiddenInput) {
                                hiddenInput.value = '';
                                hiddenInput.dispatchEvent(new Event('input'));
                            }
                        }
                    },
                    onprocessfileabort: () => {
                        form?.dispatchEvent(new CustomEvent('pond-busy', { detail: false }));
                    }
                });
                return pond;
            };

            document.querySelectorAll('.kk-filepond-video').forEach((el) => {
                attachPond(el, {
                    maxFileSize: '50MB',
                    acceptedFileTypes: ['video/mp4', 'video/webm', 'video/quicktime'],
                    labelIdle: 'Tarik file video ke sini atau <span class="filepond--label-action">Pilih Video</span> (Maks 50MB)',
                    labelFileProcessing: 'Mengunggah chunk video...',
                    labelFileProcessingComplete: 'Video siap disimpan ✓',
                    labelTapToCancel: 'Klik untuk batal',
                    labelTapToRetry: 'Klik untuk coba lagi',
                });
            });

            document.querySelectorAll('.kk-filepond-image').forEach((el) => {
                attachPond(el, {
                    maxFileSize: '8MB',
                    acceptedFileTypes: ['image/jpeg', 'image/png', 'image/webp', 'image/gif'],
                    labelIdle: 'Tarik foto ke sini atau <span class="filepond--label-action">Pilih Foto</span>',
                    labelFileProcessing: 'Mengunggah foto...',
                    labelFileProcessingComplete: 'Foto siap disimpan ✓',
                });
            });
        });

        window.mediaUploader = function (targetHash) {
            return {
                uploading: false,
                pondBusy: false,
                uploadedVideoId: '',
                uploadedThumbnailId: '',
                uploadedPhotoId: '',
                progress: 0,
                loadedBytes: 0,
                totalBytes: 0,
                statusMessage: '',
                errorMessage: false,
                successMessage: false,
                init() {
                    this.$el.addEventListener('pond-busy', (e) => {
                        this.pondBusy = !!e.detail;
                        if (this.pondBusy) {
                            this.errorMessage = false;
                            this.statusMessage = 'Sedang mengunggah file (chunked)... Tunggu hingga centang hijau sebelum klik Simpan.';
                        } else if (!this.uploading && !this.successMessage && !this.errorMessage) {
                            this.statusMessage = '';
                        }
                    });
                },
                formatMb(bytes) {
                    return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
                },
                submit(form) {
                    if (this.uploading || this.successMessage) return;
                    if (this.pondBusy) {
                        this.errorMessage = true;
                        this.statusMessage = 'Tunggu proses upload file di atas selesai (centang hijau) terlebih dahulu.';
                        return;
                    }

                    this.uploading = true;
                    this.progress = 50;
                    this.errorMessage = false;
                    this.successMessage = false;
                    this.statusMessage = 'Menyimpan data ke server...';

                    const formData = new FormData(form);
                    const xhr = new XMLHttpRequest();
                    xhr.open('POST', form.action, true);
                    xhr.setRequestHeader('Accept', 'application/json');
                    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

                    xhr.addEventListener('load', () => {
                        this.uploading = false;

                        if (xhr.status >= 200 && xhr.status < 300) {
                            let msg = 'Berhasil disimpan! Memuat ulang...';
                            try {
                                const res = JSON.parse(xhr.responseText);
                                if (res.message) msg = res.message + ' Memuat ulang...';
                            } catch (_) {}
                            this.progress = 100;
                            this.successMessage = true;
                            this.statusMessage = msg;
                            setTimeout(() => {
                                window.location.hash = targetHash;
                                window.location.reload();
                            }, 500);
                            return;
                        }

                        this.errorMessage = true;
                        try {
                            const res = JSON.parse(xhr.responseText);
                            if (res.errors) {
                                const firstKey = Object.keys(res.errors)[0];
                                this.statusMessage = 'Gagal: ' + res.errors[firstKey][0];
                                return;
                            }
                            if (res.message) {
                                this.statusMessage = 'Gagal: ' + res.message;
                                return;
                            }
                        } catch (_) {}

                        this.statusMessage = `Gagal menyimpan (HTTP ${xhr.status}). Silakan coba lagi.`;
                    });

                    xhr.addEventListener('error', () => {
                        this.uploading = false;
                        this.errorMessage = true;
                        this.statusMessage = 'Koneksi terputus saat menyimpan. Silakan coba lagi.';
                    });

                    xhr.send(formData);
                }
            };
        };
    </script>
</x-app-layout>
