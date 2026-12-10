<x-app-layout>
    <x-slot name="title">Kontributor Komersil - {{ $business->business_name }}</x-slot>

    <div class="max-w-7xl mx-auto py-4 sm:py-6 space-y-6" x-data="{ addOpen: false }">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">Kelola Kontributor Komersil</h1>
                <p class="mt-1 text-sm text-slate-500">
                    {{ $business->business_name }} ({{ $business->code }}) &bull; Rate Kontributor: <b>Rp 70.000/jam</b> &bull; Komisi Anda: <b>Rp 10.000/jam</b>
                </p>
            </div>
            <button type="button" @click="addOpen = true" class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-sm">
                + Tambah Kontributor Komersil
            </button>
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

        <!-- Referral & Rules -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-col md:flex-row md:items-center justify-between gap-4 shadow-sm">
            <div>
                <div class="text-xs font-bold uppercase text-indigo-600">Link Pendaftaran Mandiri Kontributor Bisnis</div>
                <div class="text-xs text-slate-500 mt-0.5">Bagikan link ini ke karyawan/perekam di lokasi usaha Anda.</div>
                <div class="mt-2 font-mono text-xs bg-slate-50 px-3 py-2 rounded-lg border border-slate-200 text-slate-700">
                    {{ route('register', ['ref' => $partner->referral_code]) }}
                </div>
            </div>
            <div class="text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-xl px-4 py-3 max-w-md">
                <b>Catatan Addendum:</b> 1 akun = 1 HP = 1 worker, maksimal <b>10x rekaman</b> untuk aktivitas yang sama (durasi maks 20 menit/rekaman).
            </div>
        </div>

        <!-- Workers Table -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs text-slate-500 uppercase bg-slate-50 border-b border-slate-100">
                        <tr>
                            <th class="px-6 py-3.5 font-bold">Nama &amp; Akun</th>
                            <th class="px-6 py-3.5 font-bold">WhatsApp</th>
                            <th class="px-6 py-3.5 font-bold">Bahasa</th>
                            <th class="px-6 py-3.5 font-bold">Approved / Worked</th>
                            <th class="px-6 py-3.5 font-bold">Estimasi Pendapatan</th>
                            <th class="px-6 py-3.5 font-bold">Status</th>
                            <th class="px-6 py-3.5 font-bold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($workers as $w)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-6 py-4">
                                    <div class="font-bold text-slate-900">{{ $w['name'] }}</div>
                                    <div class="text-xs text-slate-400">{{ $w['mitra_id'] }} &bull; {{ $w['email'] }}</div>
                                </td>
                                <td class="px-6 py-4 text-xs text-slate-600">{{ $w['whatsapp_number'] }}</td>
                                <td class="px-6 py-4 text-xs font-bold">{{ strtoupper($w['narration_language']) }}</td>
                                <td class="px-6 py-4 text-xs font-mono">
                                    <span class="font-bold text-slate-900">{{ $w['approved_hours'] }}j</span> / {{ $w['worked_hours'] }}j
                                </td>
                                <td class="px-6 py-4 text-xs font-bold text-emerald-700">
                                    Rp {{ number_format($w['estimated_income_idr'], 0, ',', '.') }}
                                </td>
                                <td class="px-6 py-4">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $w['status'] === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                        {{ ucfirst($w['status']) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <form method="POST" action="{{ route('business.workers.toggle-status', $w['id']) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50">
                                            {{ $w['status'] === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-10 text-center text-sm text-slate-500">
                                    Belum ada kontributor komersil terdaftar di bisnis ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Add Worker Modal -->
        <div x-show="addOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm">
            <div @click.outside="addOpen = false" class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-md p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-extrabold text-slate-900">Tambah Kontributor Komersil</h2>
                    <button type="button" @click="addOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">&times;</button>
                </div>
                <form method="POST" action="{{ route('business.workers.store') }}" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap *</label>
                        <input type="text" name="full_name" required class="w-full rounded-xl border-slate-200 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Username Akun *</label>
                        <div class="flex">
                            <input type="text" name="username" required class="w-full rounded-l-xl border-slate-200 text-sm" placeholder="budi_barista">
                            <span class="inline-flex items-center px-3 bg-slate-50 border border-l-0 border-slate-200 rounded-r-xl text-xs text-slate-500">@kamerakitaid.site</span>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">WhatsApp *</label>
                            <input type="text" name="whatsapp_number" required class="w-full rounded-xl border-slate-200 text-sm" placeholder="0812xxx">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Bahasa Narasi *</label>
                            <select name="narration_language" class="w-full rounded-xl border-slate-200 text-sm">
                                <option value="id">Indonesia</option>
                                <option value="en">English</option>
                            </select>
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
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="addOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-xs font-bold hover:bg-indigo-700">Simpan Kontributor</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
