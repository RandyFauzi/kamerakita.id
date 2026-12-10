<x-app-layout>
    <x-slot name="title">Bisnis &amp; Kontributor Komersil (Mitra)</x-slot>

    @php
        $inviteBusinessUrl = route('register.business-owner', ['ref' => $partner->referral_code]);
    @endphp

    <div class="max-w-7xl mx-auto py-4 sm:py-6 space-y-6" x-data="{ addBizOpen: false }">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">Bisnis &amp; Kontributor Komersil</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Kelola Business Owner binaan Anda &amp; pantau kontributor komersil di bawah masing-masing bisnis (Paket Rp 90.000/jam: Worker Rp 70rb + Owner Rp 10rb + Mitra Rp 10rb).
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button
                    type="button"
                    onclick="navigator.clipboard.writeText('{{ $inviteBusinessUrl }}'); this.textContent='Link Disalin!'; setTimeout(() => this.textContent='Salin Link Daftar Business Owner', 2000)"
                    class="px-4 py-2.5 rounded-xl border border-indigo-200 bg-indigo-50 text-indigo-700 text-xs font-bold hover:bg-indigo-100"
                >
                    Salin Link Daftar Business Owner
                </button>
                <button type="button" @click="addBizOpen = true" class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-sm">
                    + Tambah Business Owner
                </button>
            </div>
        </div>

        @if(session('success'))
            <div class="p-4 bg-emerald-50 rounded-xl border border-emerald-200 text-sm font-medium text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 bg-rose-50 rounded-xl border border-rose-200 text-xs text-rose-700">
                <ul class="list-disc pl-4 space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- KPIs -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Total Bisnis Binaan</div>
                <div class="mt-2 text-2xl font-extrabold text-slate-900">{{ number_format($summary['total_businesses']) }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-indigo-600">Kontributor Komersil</div>
                <div class="mt-2 text-2xl font-extrabold text-indigo-700">{{ number_format($summary['total_commercial_workers']) }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-emerald-600">Total Jam Approved</div>
                <div class="mt-2 text-2xl font-extrabold text-emerald-700">{{ number_format($summary['total_approved_hours'], 1) }} j</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-amber-600">Komisi Mitra (Rp 10rb/j)</div>
                <div class="mt-2 text-2xl font-extrabold text-amber-700">Rp {{ number_format($summary['total_mitra_commission_idr'], 0, ',', '.') }}</div>
            </div>
        </div>

        <!-- Business List -->
        <div class="space-y-4">
            @forelse($businesses as $row)
                @php
                    $biz = $row['business'];
                    $s = $row['summary'];
                    $bizWorkers = $row['workers'];
                @endphp
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="p-5 flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-100 bg-slate-50/60">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded-md text-xs font-mono font-bold bg-indigo-100 text-indigo-700">{{ $biz->code }}</span>
                                <h2 class="text-base font-extrabold text-slate-900">{{ $biz->business_name }}</h2>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Aktif</span>
                            </div>
                            <div class="text-xs text-slate-500 mt-1">
                                Owner: <b>{{ $biz->owner?->full_name ?? $biz->pic_name }}</b> ({{ $biz->owner?->email }}) &bull; {{ $biz->categoryLabel() }} &bull; {{ $biz->city }}, {{ $biz->province }}
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-4 text-xs">
                            <div class="bg-white px-3 py-2 rounded-xl border border-slate-200">
                                <div class="text-slate-400 font-semibold">Kontributor</div>
                                <div class="font-extrabold text-slate-900">{{ $s['workers_count'] }} akun</div>
                            </div>
                            <div class="bg-white px-3 py-2 rounded-xl border border-slate-200">
                                <div class="text-slate-400 font-semibold">Approved</div>
                                <div class="font-extrabold text-emerald-700">{{ $s['total_approved_hours'] }} jam</div>
                            </div>
                            <div class="bg-white px-3 py-2 rounded-xl border border-slate-200">
                                <div class="text-slate-400 font-semibold">Komisi Mitra</div>
                                <div class="font-extrabold text-indigo-700">Rp {{ number_format($s['mitra_commission_idr'], 0, ',', '.') }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="p-5">
                        @if($bizWorkers->isEmpty())
                            <div class="text-xs text-slate-400 italic">Business Owner belum menambahkan kontributor komersil.</div>
                        @else
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                @foreach($bizWorkers as $w)
                                    <div class="p-3 rounded-xl border border-slate-200 bg-slate-50/50 flex items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <div class="text-xs font-bold text-slate-900 truncate">{{ $w['name'] }}</div>
                                            <div class="text-[11px] text-slate-400 truncate">{{ $w['email'] }}</div>
                                        </div>
                                        <div class="text-right shrink-0">
                                            <div class="text-xs font-mono font-bold text-emerald-700">{{ $w['approved_hours'] }}j</div>
                                            <div class="text-[10px] text-slate-400">{{ strtoupper($w['narration_language']) }}</div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-sm text-slate-500">
                    Belum ada Business Owner di bawah naungan Mitra Anda. Klik <b>+ Tambah Business Owner</b> atau bagikan link pendaftaran Business Owner.
                </div>
            @endforelse
        </div>

        <!-- Add Business Owner Modal -->
        <div x-show="addBizOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm">
            <div @click.outside="addBizOpen = false" class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-extrabold text-slate-900">Tambah Business Owner &amp; Lokasi Usaha</h2>
                    <button type="button" @click="addBizOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">&times;</button>
                </div>
                <form method="POST" action="{{ route('vendor.businesses.store') }}" class="space-y-3.5">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Owner / PIC *</label>
                            <input type="text" name="owner_name" required class="w-full rounded-xl border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">WhatsApp Owner *</label>
                            <input type="text" name="whatsapp_number" required class="w-full rounded-xl border-slate-200 text-sm" placeholder="0812xxx">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Username Akun Owner *</label>
                        <div class="flex">
                            <input type="text" name="username" required class="w-full rounded-l-xl border-slate-200 text-sm">
                            <span class="inline-flex items-center px-3 bg-slate-50 border border-l-0 border-slate-200 rounded-r-xl text-xs text-slate-500">@kamerakitaid.site</span>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Password *</label>
                            <input type="password" name="password" required class="w-full rounded-xl border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Konfirmasi *</label>
                            <input type="password" name="password_confirmation" required class="w-full rounded-xl border-slate-200 text-sm">
                        </div>
                    </div>
                    <hr class="border-slate-100">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Tempat Usaha *</label>
                            <input type="text" name="business_name" required class="w-full rounded-xl border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kategori Bisnis *</label>
                            <select name="business_category" required class="w-full rounded-xl border-slate-200 text-sm">
                                @foreach(\App\Models\Business::CATEGORIES as $k => $v)
                                    <option value="{{ $k }}">{{ $v }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Provinsi *</label>
                            <input type="text" name="province" required class="w-full rounded-xl border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kota / Kabupaten *</label>
                            <input type="text" name="city" required class="w-full rounded-xl border-slate-200 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Lengkap *</label>
                        <textarea name="full_address" rows="2" required class="w-full rounded-xl border-slate-200 text-sm"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Grup Aktivitas Tersedia *</label>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach(\App\Models\Business::ACTIVITY_GROUPS as $gKey => $gLabel)
                                <label class="flex items-center gap-2 text-xs text-slate-700">
                                    <input type="checkbox" name="allowed_activity_groups[]" value="{{ $gKey }}" class="rounded border-slate-300 text-indigo-600">
                                    <span>{{ $gLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="addBizOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-xs font-bold hover:bg-indigo-700">Simpan Business Owner</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
