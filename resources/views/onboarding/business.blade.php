<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Onboarding Business Owner - KameraKita.ai</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-slate-50 text-slate-900 min-h-screen py-8 px-4">
    <div class="max-w-3xl mx-auto space-y-6">
        <!-- Header -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                        Commercial Track • Narrated Hands-On Collection
                    </span>
                    <h1 class="mt-2 text-2xl font-extrabold text-slate-900">Onboarding Business Owner</h1>
                    <p class="mt-1 text-sm text-slate-500">
                        Lengkapi detail tempat usaha, lokasi GPS, rekening pencairan, dan izin lokasi tertulis agar bisnis Anda langsung aktif dan dapat merekrut kontributor komersil.
                    </p>
                </div>
                <div class="text-right bg-indigo-50/70 border border-indigo-100 rounded-xl px-4 py-2.5">
                    <div class="text-[11px] font-bold uppercase text-indigo-500">Paket Rate Komersil</div>
                    <div class="text-lg font-extrabold text-indigo-700">Rp 80.000 <span class="text-xs font-semibold">/ jam</span></div>
                    <div class="text-[11px] text-slate-500">Worker Rp 70rb + Owner Rp 10rb</div>
                </div>
            </div>
        </div>

        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-4 text-sm font-semibold text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="bg-rose-50 border border-rose-200 rounded-2xl p-4 text-sm text-rose-700">
                <div class="font-bold mb-1">Mohon periksa kembali isian Anda:</div>
                <ul class="list-disc pl-5 space-y-0.5 text-xs">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('onboarding.business.save') }}" class="space-y-6">
            @csrf

            <!-- 1. Identitas Owner / PIC -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
                <h2 class="text-base font-extrabold text-slate-900 flex items-center gap-2">
                    <span class="w-6 h-6 rounded-full bg-indigo-600 text-white text-xs flex items-center justify-center">1</span>
                    Identitas Owner / PIC
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nomor WhatsApp *</label>
                        <input type="text" name="whatsapp_number" value="{{ old('whatsapp_number', $partner->whatsapp_number) }}" required class="w-full rounded-xl border-slate-200 text-sm" placeholder="0812xxxxxxxx">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">NIK KTP (16 Digit) *</label>
                        <input type="text" name="nik" maxlength="16" value="{{ old('nik', $partner->nik) }}" required class="w-full rounded-xl border-slate-200 text-sm" placeholder="16 digit NIK">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">NPWP (Opsional)</label>
                        <input type="text" name="npwp" value="{{ old('npwp', $partner->npwp) }}" class="w-full rounded-xl border-slate-200 text-sm" placeholder="Nomor NPWP">
                    </div>
                </div>
            </div>

            <!-- 2. Detail Bisnis & Kategori -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
                <h2 class="text-base font-extrabold text-slate-900 flex items-center gap-2">
                    <span class="w-6 h-6 rounded-full bg-indigo-600 text-white text-xs flex items-center justify-center">2</span>
                    Detail Bisnis &amp; Grup Aktivitas
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Tempat Usaha / Bisnis *</label>
                        <input type="text" name="business_name" value="{{ old('business_name') }}" required class="w-full rounded-xl border-slate-200 text-sm" placeholder="Contoh: Kopi Senja Banjarmasin">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kategori Bisnis *</label>
                        <select name="business_category" required class="w-full rounded-xl border-slate-200 text-sm">
                            @foreach(\App\Models\Business::CATEGORIES as $key => $label)
                                <option value="{{ $key }}" @selected(old('business_category') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Bentuk Badan Usaha *</label>
                        <select name="legal_entity_type" required class="w-full rounded-xl border-slate-200 text-sm">
                            @foreach(\App\Models\Business::LEGAL_ENTITIES as $key => $label)
                                <option value="{{ $key }}" @selected(old('legal_entity_type', 'perorangan') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">NIB / Izin (Opsional)</label>
                            <input type="text" name="nib_number" value="{{ old('nib_number') }}" class="w-full rounded-xl border-slate-200 text-sm" placeholder="Nomor NIB">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Jam Operasional</label>
                            <input type="text" name="operating_hours" value="{{ old('operating_hours', '08:00 - 22:00') }}" class="w-full rounded-xl border-slate-200 text-sm" placeholder="08:00 - 22:00">
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">Grup Aktivitas Hands-On yang Tersedia di Lokasi Ini * <span class="text-slate-400 font-normal">(Pilih minimal 1)</span></label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        @foreach(\App\Models\Business::ACTIVITY_GROUPS as $gKey => $gLabel)
                            <label class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200 hover:border-indigo-300 cursor-pointer bg-slate-50/50">
                                <input type="checkbox" name="allowed_activity_groups[]" value="{{ $gKey }}" @checked(in_array($gKey, old('allowed_activity_groups', []))) class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                <span class="text-xs font-semibold text-slate-700">{{ $gLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- 3. Alamat & Wajib GPS Lokasi Usaha -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
                <h2 class="text-base font-extrabold text-slate-900 flex items-center gap-2">
                    <span class="w-6 h-6 rounded-full bg-indigo-600 text-white text-xs flex items-center justify-center">3</span>
                    Alamat &amp; Lokasi GPS Tempat Usaha
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Provinsi *</label>
                        <input type="text" name="province" value="{{ old('province') }}" required class="w-full rounded-xl border-slate-200 text-sm" placeholder="Kalimantan Selatan">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kota / Kabupaten *</label>
                        <input type="text" name="city" value="{{ old('city') }}" required class="w-full rounded-xl border-slate-200 text-sm" placeholder="Kota Banjarmasin">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kecamatan</label>
                        <input type="text" name="district" value="{{ old('district') }}" class="w-full rounded-xl border-slate-200 text-sm" placeholder="Banjarmasin Utara">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Lengkap Tempat Usaha *</label>
                    <textarea name="full_address" rows="2" required class="w-full rounded-xl border-slate-200 text-sm" placeholder="Nama jalan, nomor bangunan, patokan lokasi...">{{ old('full_address') }}</textarea>
                </div>

                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <div class="text-xs font-bold text-slate-800">Koordinat GPS Lokasi Usaha (Wajib)</div>
                        <div id="biz-gps-status" class="text-xs text-slate-500 mt-0.5">
                            @if(old('latitude') && old('longitude'))
                                Koordinat tersimpan: {{ old('latitude') }}, {{ old('longitude') }}
                            @else
                                Klik tombol untuk mengambil koordinat GPS lokasi bisnis Anda.
                            @endif
                        </div>
                    </div>
                    <button type="button" onclick="captureBusinessGps()" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shrink-0">
                        Deteksi GPS Sekarang
                    </button>
                    <input type="hidden" name="latitude" id="biz-lat" value="{{ old('latitude') }}">
                    <input type="hidden" name="longitude" id="biz-lng" value="{{ old('longitude') }}">
                    <input type="hidden" name="gps_accuracy_meters" id="biz-acc" value="{{ old('gps_accuracy_meters') }}">
                </div>
            </div>

            <!-- 4. Rekening Pencairan Bisnis -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
                <h2 class="text-base font-extrabold text-slate-900 flex items-center gap-2">
                    <span class="w-6 h-6 rounded-full bg-indigo-600 text-white text-xs flex items-center justify-center">4</span>
                    Rekening Pencairan Bisnis
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Bank *</label>
                        <input type="text" name="bank_name" value="{{ old('bank_name') }}" required class="w-full rounded-xl border-slate-200 text-sm" placeholder="BCA / Mandiri / BRI / BNI">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Rekening *</label>
                        <input type="text" name="bank_account_number" value="{{ old('bank_account_number') }}" required class="w-full rounded-xl border-slate-200 text-sm" placeholder="1234567890">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Pemilik Rekening *</label>
                        <input type="text" name="bank_account_owner" value="{{ old('bank_account_owner', $partner->full_name) }}" required class="w-full rounded-xl border-slate-200 text-sm">
                    </div>
                </div>
            </div>

            <!-- 5. Izin Lokasi Tertulis & Aturan Addendum -->
            <div class="bg-white rounded-2xl border border-indigo-200 p-6 shadow-sm space-y-4">
                <h2 class="text-base font-extrabold text-slate-900 flex items-center gap-2">
                    <span class="w-6 h-6 rounded-full bg-indigo-600 text-white text-xs flex items-center justify-center">5</span>
                    Izin Lokasi Tertulis (Site Permission) &amp; Aturan Addendum
                </h2>
                <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900 space-y-1.5">
                    <div class="font-bold">Ketentuan Wajib Narrated Hands-On Collection:</div>
                    <ul class="list-disc pl-4 space-y-1">
                        <li><b>1 Akun = 1 HP = 1 Worker</b>, maksimal <b>10x rekaman</b> untuk aktivitas yang sama (durasi 1–20 menit/rekaman).</li>
                        <li>Narasi dilakukan secara <b>live saat merekam</b> (minimal 25 kata/menit, tanpa musik/radio/TV).</li>
                        <li>Dilarang merekam pekerjaan rumah tangga biasa, masak rumahan biasa, *beauty*, olahraga, *driving*, serta wajib memastikan seluruh orang yang terlihat di kamera berusia <b>18 tahun ke atas</b>.</li>
                        <li>Seluruh footage bersifat <b>eksklusif</b> untuk 1618 Robotics / KameraKita AI.</li>
                    </ul>
                </div>

                <label class="flex items-start gap-3 cursor-pointer">
                    <input type="checkbox" name="site_permission_accepted" value="1" required class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <span class="text-xs text-slate-700 leading-relaxed">
                        Saya selaku pemilik / pengelola usaha memberikan <b>Izin Lokasi Tertulis (Written Site Permission)</b> untuk perekaman video hands-on komersil di tempat usaha saya sesuai Addendum 1618 Robotics, dan memastikan setiap orang yang terekam berusia 18+ serta telah memberikan persetujuan.
                    </span>
                </label>

                <label class="flex items-start gap-3 cursor-pointer">
                    <input type="checkbox" name="tos_accepted" value="1" required class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <span class="text-xs text-slate-700 leading-relaxed">
                        Saya menyetujui Syarat &amp; Ketentuan KameraKita AI serta menjamin keaslian seluruh data yang diisi.
                    </span>
                </label>
            </div>

            <button type="submit" class="w-full py-3.5 px-6 rounded-2xl bg-indigo-600 hover:bg-indigo-700 text-white font-extrabold text-sm shadow-lg shadow-indigo-500/20 transition">
                Simpan &amp; Aktifkan Dashboard Business Owner
            </button>
        </form>
    </div>

    <script>
        function captureBusinessGps() {
            const statusEl = document.getElementById('biz-gps-status');
            if (!navigator.geolocation) {
                statusEl.textContent = 'Browser Anda tidak mendukung GPS.';
                statusEl.className = 'text-xs text-rose-600 font-semibold mt-0.5';
                return;
            }
            statusEl.textContent = 'Mengambil koordinat GPS...';
            statusEl.className = 'text-xs text-indigo-600 font-semibold mt-0.5';
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    const lat = pos.coords.latitude.toFixed(7);
                    const lng = pos.coords.longitude.toFixed(7);
                    document.getElementById('biz-lat').value = lat;
                    document.getElementById('biz-lng').value = lng;
                    document.getElementById('biz-acc').value = pos.coords.accuracy ? pos.coords.accuracy.toFixed(2) : '';
                    statusEl.textContent = `GPS Terdeteksi: ${lat}, ${lng} (akurasi ~${Math.round(pos.coords.accuracy || 0)}m)`;
                    statusEl.className = 'text-xs text-emerald-700 font-bold mt-0.5';
                },
                (err) => {
                    statusEl.textContent = 'Gagal mengakses GPS: ' + err.message + '. Pastikan izin lokasi aktif.';
                    statusEl.className = 'text-xs text-rose-600 font-semibold mt-0.5';
                },
                { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
            );
        }
    </script>
</body>
</html>
