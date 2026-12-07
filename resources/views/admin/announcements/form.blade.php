@php
    $isEdit = $announcement->exists;
    $selectedRoles = old('target_roles', $announcement->target_roles ?? ['all']);
    $existingImageUrl = $isEdit && $announcement->image_path ? route('announcements.image', $announcement) : null;
@endphp

<x-app-layout>
    <x-slot name="title">{{ $isEdit ? 'Edit Pop-up Informasi' : 'Buat Pop-up Informasi' }}</x-slot>

    <div
        class="max-w-6xl mx-auto py-4 sm:py-6 space-y-6"
        x-data="{
            title: @js(old('title', $announcement->title ?? '')),
            badgeLabel: @js(old('badge_label', $announcement->badge_label ?? '')),
            type: @js(old('type', $announcement->type ?? 'info')),
            body: @js(old('body', $announcement->body ?? '')),
            ctaLabel: @js(old('cta_label', $announcement->cta_label ?? '')),
            ctaUrl: @js(old('cta_url', $announcement->cta_url ?? '')),
            roles: @js($selectedRoles),
            previewImage: @js($existingImageUrl),
            removeImage: false,
            toggleRole(role) {
                if (role === 'all') {
                    this.roles = ['all'];
                    return;
                }
                this.roles = this.roles.filter(r => r !== 'all');
                if (this.roles.includes(role)) {
                    this.roles = this.roles.filter(r => r !== role);
                } else {
                    this.roles.push(role);
                }
                if (this.roles.length === 0) {
                    this.roles = ['all'];
                }
            },
            onFileChange(e) {
                const file = e.target.files[0];
                if (!file) return;
                this.removeImage = false;
                const reader = new FileReader();
                reader.onload = (ev) => { this.previewImage = ev.target.result; };
                reader.readAsDataURL(file);
            },
            clearImage() {
                this.previewImage = null;
                this.removeImage = true;
                if (this.$refs.imageInput) this.$refs.imageInput.value = '';
            },
            typeTheme() {
                return {
                    info: { badge: 'bg-blue-100 text-blue-800', btn: 'bg-blue-600', def: 'Informasi' },
                    success: { badge: 'bg-emerald-100 text-emerald-800', btn: 'bg-emerald-600', def: 'Pembaruan' },
                    warning: { badge: 'bg-amber-100 text-amber-800', btn: 'bg-amber-600', def: 'Perhatian' },
                    urgent: { badge: 'bg-rose-100 text-rose-800', btn: 'bg-rose-600', def: 'Penting' }
                }[this.type] || { badge: 'bg-blue-100 text-blue-800', btn: 'bg-blue-600', def: 'Informasi' };
            }
        }"
    >
        <!-- Header -->
        <div class="flex items-center justify-between gap-4">
            <div>
                <a href="{{ route('admin.announcements.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-500 hover:text-slate-800 mb-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                    Kembali ke Daftar Pop-up
                </a>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">
                    {{ $isEdit ? 'Edit Pop-up Informasi' : 'Buat Pop-up Informasi Baru' }}
                </h1>
            </div>
        </div>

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

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Form -->
            <form
                action="{{ $isEdit ? route('admin.announcements.update', $announcement) : route('admin.announcements.store') }}"
                method="POST"
                enctype="multipart/form-data"
                class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-6"
            >
                @csrf
                @if($isEdit)
                    @method('PUT')
                @endif
                <input type="hidden" name="remove_image" :value="removeImage ? 1 : 0">

                <!-- 1. Konten Utama -->
                <div class="space-y-4">
                    <h2 class="text-sm font-extrabold uppercase tracking-wider text-slate-400">1. Konten Pop-up</h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Tipe / Nuansa</label>
                            <select name="type" x-model="type" class="w-full rounded-xl border-slate-200 text-sm focus:border-blue-500 focus:ring-blue-500">
                                @foreach($types as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Label Badge <span class="font-normal text-slate-400">(opsional)</span></label>
                            <input
                                type="text"
                                name="badge_label"
                                x-model="badgeLabel"
                                maxlength="60"
                                placeholder="Contoh: INFO PAYROLL"
                                class="w-full rounded-xl border-slate-200 text-sm focus:border-blue-500 focus:ring-blue-500"
                            >
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Judul Pop-up <span class="text-rose-500">*</span></label>
                        <input
                            type="text"
                            name="title"
                            x-model="title"
                            required
                            maxlength="255"
                            placeholder="Contoh: Jadwal Pencairan Periode Ini"
                            class="w-full rounded-xl border-slate-200 text-sm focus:border-blue-500 focus:ring-blue-500"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            Isi Pesan <span class="text-rose-500">*</span>
                            <span class="font-normal text-slate-400">(mendukung shortcut Ctrl+B, Ctrl+I, Ctrl+K, dan list)</span>
                        </label>
                        <input
                            id="announcement-body-input"
                            type="hidden"
                            name="body"
                            value="{{ old('body', $announcement->body ?? '') }}"
                        >
                        <trix-editor
                            input="announcement-body-input"
                            placeholder="Tulis informasi yang ingin disampaikan ke pengguna..."
                            @trix-change="body = $event.target.value"
                            @trix-file-accept.prevent
                            class="trix-content text-sm text-slate-700 bg-white"
                        ></trix-editor>
                    </div>

                    <!-- Image Upload with Optimization -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            Gambar / Banner <span class="font-normal text-slate-400">(opsional, otomatis di-optimize ke WebP ringan)</span>
                        </label>
                        <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                            <label class="flex-1 cursor-pointer flex items-center justify-center gap-2 px-4 py-3 rounded-xl border-2 border-dashed border-slate-200 hover:border-blue-400 hover:bg-blue-50/40 transition-colors text-xs font-semibold text-slate-600">
                                <svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                <span>Pilih atau Ganti Gambar (JPG/PNG/WebP, maks 5MB)</span>
                                <input x-ref="imageInput" type="file" name="image" accept="image/*" @change="onFileChange" class="sr-only">
                            </label>
                            <button
                                type="button"
                                x-show="previewImage"
                                @click="clearImage()"
                                class="px-3 py-2.5 rounded-xl border border-rose-200 bg-rose-50 text-xs font-bold text-rose-700 hover:bg-rose-100"
                            >
                                Hapus Gambar
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Teks Tombol CTA <span class="font-normal text-slate-400">(opsional)</span></label>
                            <input
                                type="text"
                                name="cta_label"
                                x-model="ctaLabel"
                                maxlength="80"
                                placeholder="Contoh: Buka Profil"
                                class="w-full rounded-xl border-slate-200 text-sm focus:border-blue-500 focus:ring-blue-500"
                            >
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Link Tujuan CTA <span class="font-normal text-slate-400">(opsional)</span></label>
                            <input
                                type="text"
                                name="cta_url"
                                x-model="ctaUrl"
                                maxlength="500"
                                placeholder="Contoh: /profile atau https://..."
                                class="w-full rounded-xl border-slate-200 text-sm focus:border-blue-500 focus:ring-blue-500"
                            >
                        </div>
                    </div>
                </div>

                <hr class="border-slate-100">

                <!-- 2. Target Role -->
                <div class="space-y-3">
                    <h2 class="text-sm font-extrabold uppercase tracking-wider text-slate-400">2. Target Role Penerima</h2>
                    <div class="flex flex-wrap gap-2">
                        @foreach($roleOptions as $roleKey => $roleLabel)
                            <button
                                type="button"
                                @click="toggleRole('{{ $roleKey }}')"
                                :class="roles.includes('{{ $roleKey }}')
                                    ? 'bg-blue-600 text-white border-blue-600 shadow-sm'
                                    : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'"
                                class="px-3.5 py-2 rounded-xl border text-xs font-bold transition-all"
                            >
                                {{ $roleLabel }}
                            </button>
                        @endforeach
                    </div>
                    <template x-for="r in roles" :key="r">
                        <input type="hidden" name="target_roles[]" :value="r">
                    </template>
                </div>

                <hr class="border-slate-100">

                <!-- 3. Aturan Muncul & Jadwal -->
                <div class="space-y-4">
                    <h2 class="text-sm font-extrabold uppercase tracking-wider text-slate-400">3. Aturan Muncul & Jadwal</h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach($frequencies as $freqKey => $freqMeta)
                            <label class="relative flex cursor-pointer rounded-xl border p-3.5 transition-all has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50/60 border-slate-200 hover:border-slate-300">
                                <input
                                    type="radio"
                                    name="frequency"
                                    value="{{ $freqKey }}"
                                    class="mt-0.5 text-blue-600 focus:ring-blue-500"
                                    @checked(old('frequency', $announcement->frequency ?? 'once') === $freqKey)
                                >
                                <span class="ml-2.5">
                                    <span class="block text-xs font-bold text-slate-900">{{ $freqMeta['label'] }}</span>
                                    <span class="block text-[11px] text-slate-500 mt-0.5">{{ $freqMeta['description'] }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Mulai Tampil <span class="font-normal text-slate-400">(opsional)</span></label>
                            <input
                                type="datetime-local"
                                name="starts_at"
                                value="{{ old('starts_at', $announcement->starts_at?->format('Y-m-d\TH:i')) }}"
                                class="w-full rounded-xl border-slate-200 text-xs focus:border-blue-500 focus:ring-blue-500"
                            >
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Selesai Tampil <span class="font-normal text-slate-400">(opsional)</span></label>
                            <input
                                type="datetime-local"
                                name="ends_at"
                                value="{{ old('ends_at', $announcement->ends_at?->format('Y-m-d\TH:i')) }}"
                                class="w-full rounded-xl border-slate-200 text-xs focus:border-blue-500 focus:ring-blue-500"
                            >
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Prioritas <span class="font-normal text-slate-400">(angka lebih besar = lebih dulu)</span></label>
                            <input
                                type="number"
                                name="priority"
                                value="{{ old('priority', $announcement->priority ?? 0) }}"
                                min="-100"
                                max="1000"
                                class="w-full rounded-xl border-slate-200 text-sm focus:border-blue-500 focus:ring-blue-500"
                            >
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Syarat Khusus Penerima</label>
                            <select name="condition_type" class="w-full rounded-xl border-slate-200 text-sm focus:border-blue-500 focus:ring-blue-500">
                                @foreach($conditions as $condKey => $condLabel)
                                    <option value="{{ $condKey }}" @selected(old('condition_type', $announcement->condition_type ?? 'none') === $condKey)>
                                        {{ $condLabel }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="flex items-end pb-2">
                            <label class="inline-flex items-center gap-2.5 cursor-pointer">
                                <input
                                    type="checkbox"
                                    name="is_active"
                                    value="1"
                                    class="rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                                    @checked(old('is_active', $announcement->is_active ?? true))
                                >
                                <span class="text-sm font-semibold text-slate-700">Aktifkan pop-up ini</span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="pt-2 flex items-center justify-end gap-3">
                    <a href="{{ route('admin.announcements.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-200 text-sm font-semibold text-slate-600 hover:bg-slate-50">
                        Batal
                    </a>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-sm font-bold text-white shadow-sm transition-colors">
                        {{ $isEdit ? 'Simpan Perubahan' : 'Simpan & Publikasikan' }}
                    </button>
                </div>
            </form>

            <!-- Live Preview -->
            <div class="lg:col-span-5 lg:sticky lg:top-24 space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-extrabold uppercase tracking-wider text-slate-400">Live Preview Pop-up</span>
                    <span class="text-[11px] font-semibold text-slate-400">Tampilan di layar pengguna</span>
                </div>

                <div class="rounded-2xl bg-slate-900/10 p-4 border border-slate-200/80">
                    <div class="w-full overflow-hidden rounded-2xl bg-white shadow-xl border border-slate-100">
                        <template x-if="previewImage">
                            <div class="w-full bg-slate-100 border-b border-slate-100">
                                <img :src="previewImage" alt="Preview" class="w-full max-h-48 object-cover">
                            </div>
                        </template>

                        <div class="p-5">
                            <span
                                class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-bold uppercase tracking-wide"
                                :class="typeTheme().badge"
                                x-text="badgeLabel || typeTheme().def"
                            ></span>

                            <h3 class="mt-2 text-base font-extrabold text-slate-900 leading-snug" x-text="title || 'Judul Pop-up Informasi'"></h3>

                            <div
                                class="mt-2 text-xs text-slate-600 leading-relaxed space-y-1.5 [&_a]:text-blue-600 [&_a]:underline [&_ul]:list-disc [&_ul]:pl-5 [&_ol]:list-decimal [&_ol]:pl-5"
                                x-html="body || '<p>Isi pesan pengumuman akan tampil di sini...</p>'"
                            ></div>

                            <div class="mt-5 flex justify-end gap-2">
                                <span class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600" x-text="ctaUrl ? 'Tutup' : 'Mengerti'"></span>
                                <template x-if="ctaUrl">
                                    <span class="px-4 py-2 rounded-xl text-xs font-bold text-white" :class="typeTheme().btn" x-text="ctaLabel || 'Lihat Detail'"></span>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
