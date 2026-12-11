<?php

namespace App\Http\Controllers;

use App\Models\Partner;
use App\Models\User;
use App\Services\PartnerActivityStatusService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ManagePartnerDemographicsController extends Controller
{
    public function index(Request $request)
    {
        $perPage = $request->validate([
            'per_page' => ['nullable', Rule::in(['15', '50', '100', 'all'])],
        ])['per_page'] ?? '15';
        app(PartnerActivityStatusService::class)->syncAllIfDue();

        $search = $request->input('search');
        $role = $request->input('role');
        $status = $request->input('status');
        $group = $request->input('group');
        
        // Spreadsheet Column-Specific Filters
        $mitraId = $request->input('mitra_id');
        $fullName = $request->input('full_name');
        $hourlyRate = $request->input('hourly_rate');
        $headstrap = $request->input('headstrap');
        $whatsapp = $request->input('whatsapp');
        $bankAccountNumber = $request->input('bank_account_number');
        $mitraParent = $request->input('mitra_parent');
        $recruiterParent = $request->input('recruiter_parent');
        $clientRegistered = $request->input('client_registered');
        $workerType = $request->input('worker_type'); // new filter

        $todayDateString = now()->toDateString();
        
        $totalUsers = Partner::count();
        $totalWorkers = Partner::where('partner_role', 'worker')->count();
        $totalMitra = Partner::where('partner_role', 'mitra')->count();
        $totalMainAccounts = Partner::where('partner_role', Partner::ROLE_MAIN_ACCOUNT)->count();
        $totalRekruter = Partner::where('partner_role', 'rekruter')->count();
        $totalSuspended = Partner::where('status', 'suspended')->count();
        
        // Pernah aktif = pernah mengirim laporan minimal 1x (sepanjang waktu)
        $totalActive = Partner::where('status', '!=', 'suspended')
            ->whereHas('videoWorkReports')
            ->count();

        // Belum pernah aktif = belum pernah kirim laporan sama sekali
        $totalInactive = Partner::where('status', '!=', 'suspended')
            ->whereDoesntHave('videoWorkReports')
            ->count();

        $summary = [
            'total_users' => $totalUsers,
            'total_workers' => $totalWorkers,
            'total_mitra' => $totalMitra,
            'total_main_accounts' => $totalMainAccounts,
            'total_rekruter' => $totalRekruter,
            'total_active' => $totalActive,
            'total_inactive' => $totalInactive,
            'total_suspended' => $totalSuspended,
        ];

        $activationGroups = \App\Models\ActivationCode::select('group_name')
            ->distinct()
            ->whereNotNull('group_name')
            ->orderBy('group_name')
            ->pluck('group_name');

        $partners = $this->buildFilteredPartnersQuery($request);

        $partners = $partners
            ->paginate($perPage === 'all' ? max(1, (clone $partners)->count()) : (int) $perPage,
                ['*'], 'page', $perPage === 'all' ? 1 : null)
            ->withQueryString();

        $mitraList = Partner::whereIn('partner_role', Partner::TEAM_PARENT_ROLES)->get();

        return view('partners.index', compact(
            'partners', 'search', 'role', 'status', 'group', 'summary',
            'mitraId', 'fullName', 'hourlyRate', 'headstrap', 'whatsapp', 'bankAccountNumber',
            'mitraParent', 'recruiterParent', 'clientRegistered', 'mitraList', 'activationGroups'
        ));
    }

    public function create()
    {
        // Get potential Mitra / Main Account (Coordinators) for parent selection
        $mitraList = Partner::whereIn('partner_role', Partner::TEAM_PARENT_ROLES)->get();

        // Auto-generate next KMK-XXX code
        $nextMitraId = \App\Models\Partner::nextMitraId();

        return view('partners.create', compact('mitraList', 'nextMitraId'));
    }

    public function store(Request $request)
    {
        abort_if(! app(\App\Services\MainAccountMode::class)->enabled() && $request->input('partner_role') === Partner::ROLE_MAIN_ACCOUNT, 403);

        $validated = $request->validate([
            'partner_role' => ['required', Rule::in(Partner::ALL_ROLES)],
            'mitra_parent_id' => 'nullable|exists:partners,id',
            'mitra_id' => 'required|string|unique:partners,mitra_id',
            'nik' => 'nullable|string|max:30|unique:partners,nik',
            'npwp' => 'nullable|string|max:32',
            'tax_entity_type' => 'nullable|in:orang_pribadi,badan',
            'ptkp_status' => 'nullable|string|max:16',
            'is_tax_exempt' => 'nullable|boolean',
            'full_name' => 'required|string|max:255',
            'registration_date' => 'nullable|date',
            'whatsapp_number' => 'required|string|max:20',
            'email' => ['required', 'email', 'max:100', 'unique:partners,email', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'full_address' => 'nullable|string',
            'country_code' => 'nullable|string|size:2',
            'payment_method' => 'nullable|string|in:bank_transfer,airtm',
            'airtm_username' => 'nullable|string|max:255',
            'bank_name' => 'nullable|string|max:100',
            'bank_account_number' => 'nullable|string|max:50',
            'bank_account_owner' => 'nullable|string|max:255',
            'smartphone_type' => 'nullable|string|max:100',
            'has_headstrap' => 'required|boolean',
            'status' => 'required|in:active,inactive,suspended',
            'group_name' => 'nullable|string|max:50',
            'is_client_registered' => 'required|boolean',
            'base_hourly_rate' => 'required|numeric|min:0',
            'is_vip' => 'nullable|boolean',
            'bypass_worker_bank_onboarding' => 'nullable|boolean',
        ]);

        // Keep fallback support for older migration fields
        $validated['account_number'] = $validated['bank_account_number'] ?? null;
        $validated['account_owner_name'] = $validated['bank_account_owner'] ?? null;

        DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['full_name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => $validated['partner_role'],
                'email_verified_at' => now(),
            ]);

            unset($validated['password']);

            Partner::create([
                ...$validated,
                'is_vip' => $validated['is_vip'] ?? false,
                'bypass_worker_bank_onboarding' => isset($validated['bypass_worker_bank_onboarding']) ? (bool)$validated['bypass_worker_bank_onboarding'] : true,
                'user_id' => $user->id,
            ]);
        });

        \App\Services\ActivityLogger::log('partner.create', "Mendaftarkan mitra/worker baru: {$validated['full_name']} (Role: {$validated['partner_role']}, ID: {$validated['mitra_id']})");

        return redirect()->route('partners.index')->with('success', 'Mitra/Worker berhasil didaftarkan dan akun login sudah dibuat!');
    }

    public function edit(Partner $partner)
    {
        $partner->load('user');

        $mitraList = Partner::whereIn('partner_role', Partner::TEAM_PARENT_ROLES)
            ->where('id', '!=', $partner->id)
            ->get();

        return view('partners.edit', compact('partner', 'mitraList'));
    }

    public function update(Request $request, Partner $partner)
    {
        abort_if(! app(\App\Services\MainAccountMode::class)->enabled() && $request->input('partner_role') === Partner::ROLE_MAIN_ACCOUNT && $partner->partner_role !== Partner::ROLE_MAIN_ACCOUNT, 403);

        $validated = $request->validate([
            'partner_role' => ['required', Rule::in(Partner::ALL_ROLES)],
            'mitra_parent_id' => 'nullable|exists:partners,id',
            'nik' => 'nullable|string|max:30|unique:partners,nik,'.$partner->id,
            'npwp' => 'nullable|string|max:32',
            'tax_entity_type' => 'nullable|in:orang_pribadi,badan',
            'ptkp_status' => 'nullable|string|max:16',
            'is_tax_exempt' => 'nullable|boolean',
            'full_name' => 'required|string|max:255',
            'registration_date' => 'nullable|date',
            'whatsapp_number' => 'required|string|max:20',
            'email' => [
                'required',
                'email',
                'max:100',
                Rule::unique('partners', 'email')->ignore($partner->id),
                Rule::unique('users', 'email')->ignore($partner->user_id),
            ],
            'password' => [$partner->user_id ? 'nullable' : 'required', 'confirmed', Password::min(8)],
            'full_address' => 'nullable|string',
            'country_code' => 'nullable|string|size:2',
            'payment_method' => 'nullable|string|in:bank_transfer,airtm',
            'airtm_username' => 'nullable|string|max:255',
            'bank_name' => 'nullable|string|max:100',
            'bank_account_number' => 'nullable|string|max:50',
            'bank_account_owner' => 'nullable|string|max:255',
            'smartphone_type' => 'nullable|string|max:100',
            'has_headstrap' => 'required|boolean',
            'status' => 'required|in:active,inactive,suspended',
            'group_name' => 'nullable|string|max:50',
            'is_client_registered' => 'required|boolean',
            'base_hourly_rate' => 'required|numeric|min:0',
            'is_vip' => 'nullable|boolean',
            'bypass_worker_bank_onboarding' => 'nullable|boolean',
        ]);

        // Keep fallback support for older migration fields
        $validated['account_number'] = $validated['bank_account_number'] ?? null;
        $validated['account_owner_name'] = $validated['bank_account_owner'] ?? null;

        // Preventive Validation: Don't allow demoting to Worker if they still have team members
        if ($partner->partner_role !== 'worker' && $validated['partner_role'] === 'worker') {
            $childWorkersCount = \App\Models\Partner::where('mitra_parent_id', $partner->id)
                ->orWhere('recruiter_partner_id', $partner->id)
                ->count();

            if ($childWorkersCount > 0) {
                return redirect()->back()->withInput()->with('error', "Tidak bisa mengubah status! Mitra/Rekruter ini masih memiliki {$childWorkersCount} Worker di bawahnya. Kosongkan/pindahkan dulu Workernya sebelum mengubah status.");
            }
        }

        DB::transaction(function () use ($partner, $validated, $request) {
            $password = $validated['password'] ?? null;
            unset($validated['password']);

            $user = $partner->user ?: new User;
            $user->name = $validated['full_name'];
            $user->email = $validated['email'];
            $user->role = $validated['partner_role'];
            $user->email_verified_at = $user->email_verified_at ?: now();

            if ($validated['partner_role'] === Partner::ROLE_BUSINESS_OWNER && empty($partner->business_id)) {
                $user->has_completed_onboarding = false;
            }

            if ($password) {
                $user->password = Hash::make($password);
            }

            $user->save();

            $partner->update([
                ...$validated,
                'project_track' => $validated['partner_role'] === Partner::ROLE_BUSINESS_OWNER
                    ? Partner::TRACK_COMMERCIAL
                    : ($partner->project_track ?: Partner::TRACK_HOUSEHOLD),
                'tax_entity_type' => $validated['tax_entity_type'] ?? ($partner->tax_entity_type ?: 'orang_pribadi'),
                'ptkp_status' => $validated['ptkp_status'] ?? ($partner->ptkp_status ?: 'TK/0'),
                'is_tax_exempt' => $request->has('is_tax_exempt') ? $request->boolean('is_tax_exempt') : $partner->is_tax_exempt,
                'is_vip' => $validated['is_vip'] ?? false,
                'bypass_worker_bank_onboarding' => isset($validated['bypass_worker_bank_onboarding']) ? (bool)$validated['bypass_worker_bank_onboarding'] : $partner->bypassesWorkerBankOnboarding(),
                'user_id' => $user->id,
            ]);
        });

        \App\Services\ActivityLogger::log('partner.update', "Memperbarui data mitra/worker: {$validated['full_name']} (ID: {$partner->mitra_id})");

        return redirect()->route('partners.index')->with('success', 'Data mitra/worker dan akun login berhasil diperbarui!');
    }

    public function toggleWorkerBankBypass(Request $request, Partner $partner)
    {
        if (!$partner->isTeamParent()) {
            return redirect()->back()->with('error', 'Hanya Mitra atau Main Account yang dapat memiliki pengaturan rekening worker tim.');
        }

        $currentStatus = $partner->bypassesWorkerBankOnboarding();
        $newStatus = $request->has('bypass') ? $request->boolean('bypass') : !$currentStatus;

        $partner->update([
            'bypass_worker_bank_onboarding' => $newStatus,
        ]);

        $statusText = $newStatus 
            ? 'Aktif (Pencairan worker via rekening Mitra, onboarding rekening dibypass)' 
            : 'Nonaktif (Worker tim wajib mengisi data rekening pribadi masing-masing saat onboarding)';

        \App\Services\ActivityLogger::log('partner.update', "Mengubah pengaturan sistem rekening worker Mitra {$partner->full_name} ({$partner->mitra_id}) menjadi: {$statusText}");

        return redirect()->back()->with('success', "Pengaturan rekening worker untuk Mitra {$partner->full_name} berhasil diperbarui: {$statusText}");
    }

    public function destroy(Partner $partner)
    {
        DB::transaction(function () use ($partner) {
            $user = $partner->user;
            $partner->delete();

            if ($user) {
                $user->delete();
            }
        });

        \App\Services\ActivityLogger::log('partner.delete', "Menghapus mitra/worker: {$partner->full_name} (ID: {$partner->mitra_id})");

        return redirect()->route('partners.index')->with('success', 'Mitra/Worker berhasil dihapus dari sistem.');
    }

    public function exportContacts(Request $request)
    {
        $partners = $this->buildFilteredPartnersQuery($request)->get();

        if ($request->wantsJson() || $request->input('format') === 'json') {
            $data = $partners->map(function ($partner) {
                $email = !empty($partner->user?->email) ? $partner->user->email : (!empty($partner->email) ? $partner->email : '');
                $bankAccount = $partner->bank_account_number ?: ($partner->account_number ?: '');

                return [
                    'id' => $partner->id,
                    'name' => trim((string)$partner->full_name),
                    'email' => trim((string)$email),
                    'whatsapp' => trim((string)($partner->whatsapp_number ?? '')),
                    'bank_account' => trim((string)$bankAccount),
                    'bank_name' => trim((string)($partner->bank_name ?? '')),
                ];
            });

            return response()->json($data);
        }

        $type = $request->input('type');
        if ($type === 'email') {
            $emails = $partners->map(function ($p) {
                return !empty($p->user?->email) ? $p->user->email : (!empty($p->email) ? $p->email : null);
            })->filter(fn($e) => !empty($e) && $e !== 'Tidak ada email')->unique()->values();

            return response($emails->implode(', '), 200)->header('Content-Type', 'text/plain');
        } elseif ($type === 'whatsapp') {
            $numbers = $partners->map(function ($p) {
                return trim((string)$p->whatsapp_number);
            })->filter(fn($w) => !empty($w) && $w !== '-')->values();

            return response($numbers->implode("\n"), 200)->header('Content-Type', 'text/plain');
        } elseif ($type === 'bank_account') {
            $accounts = $partners->map(function ($p) {
                return trim((string)($p->bank_account_number ?: $p->account_number));
            })->filter(fn($a) => !empty($a) && $a !== '-' && strtolower($a) !== 'n/a')->values();

            return response($accounts->implode("\n"), 200)->header('Content-Type', 'text/plain');
        } elseif ($type === 'name') {
            $names = $partners->map(function ($p) {
                return trim((string)$p->full_name);
            })->filter(fn($n) => !empty($n))->values();

            return response($names->implode("\n"), 200)->header('Content-Type', 'text/plain');
        }

        $output = "";
        foreach ($partners as $partner) {
            $email = $partner->user?->email ?? $partner->email ?? 'Tidak ada email';
            $output .= "{$partner->full_name} ({$email})\n";
        }

        return response($output, 200)
            ->header('Content-Type', 'text/plain');
    }

    public function bulkUpdate(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'required|distinct|exists:partners,id',
            'group_name' => 'nullable|string|max:50',
            'status' => 'nullable|string|in:no_change,active,inactive,suspended',
            'has_headstrap' => 'nullable|string|in:no_change,yes,no',
            'is_client_registered' => 'nullable|string|in:no_change,yes,no',
            'base_hourly_rate' => 'nullable|numeric|min:0',
            'mitra_parent_id' => 'nullable|string|in:no_change,clear,other',
            'selected_parent_id' => 'nullable|exists:partners,id',
        ]);

        $ids = $validated['ids'];
        $updateData = [];

        if (isset($validated['group_name']) && $validated['group_name'] !== 'no_change') {
            $updateData['group_name'] = $validated['group_name'] === 'clear' ? null : $validated['group_name'];
        }

        if (isset($validated['status']) && $validated['status'] !== 'no_change') {
            $updateData['status'] = $validated['status'];
        }

        if (isset($validated['has_headstrap']) && $validated['has_headstrap'] !== 'no_change') {
            $updateData['has_headstrap'] = $validated['has_headstrap'] === 'yes' ? 1 : 0;
        }

        if (isset($validated['is_client_registered']) && $validated['is_client_registered'] !== 'no_change') {
            $updateData['is_client_registered'] = $validated['is_client_registered'] === 'yes' ? 1 : 0;
        }

        if ($request->filled('base_hourly_rate')) {
            $updateData['base_hourly_rate'] = $validated['base_hourly_rate'];
        }

        if (isset($validated['mitra_parent_id']) && $validated['mitra_parent_id'] !== 'no_change') {
            if ($validated['mitra_parent_id'] === 'clear') {
                $updateData['mitra_parent_id'] = null;
            } elseif ($validated['mitra_parent_id'] === 'other' && $request->filled('selected_parent_id')) {
                $updateData['mitra_parent_id'] = $validated['selected_parent_id'];
            }
        }

        if (!empty($updateData)) {
            Partner::whereIn('id', $ids)->update($updateData);
        }

        $count = count($ids);
        $changedFields = implode(', ', array_keys($updateData));
        \App\Services\ActivityLogger::log('partner.bulk_update', "Melakukan sunting massal untuk {$count} mitra/worker. Kolom yang diubah: {$changedFields}");

        return redirect()->back()->with('success', count($ids) . ' akun kemitraan berhasil disunting secara massal!');
    }

    /**
     * Export filtered partners/workers into Excel (.xlsx) or CSV format.
     */
    public function export(Request $request)
    {
        $partners = $this->buildFilteredPartnersQuery($request)->get();
        $format = strtolower((string)$request->input('format', 'xlsx'));

        \App\Services\ActivityLogger::log('partner.export', "Mengekspor data mitra/worker ({$format}) sebanyak {$partners->count()} baris.");

        if ($format === 'csv') {
            $filename = 'data_mitra_worker_' . date('Y-m-d_H-i-s') . '.csv';

            return response()->streamDownload(function () use ($partners) {
                $file = fopen('php://output', 'w');
                // UTF-8 BOM for Excel compatibility
                fputs($file, "\xEF\xBB\xBF");
                fputcsv($file, [
                    'No',
                    'ID Vendor',
                    'Nama Lengkap',
                    'Email',
                    'Peran',
                    'Grup',
                    'Tarif per Jam (IDR)',
                    'Headstrap',
                    'No WhatsApp',
                    'Nama Bank',
                    'Nomor Rekening',
                    'Nama Pemilik Rekening',
                    'Vendor Atasan',
                    'Rekruter',
                    'Registrasi Klien',
                    'Tanggal Daftar',
                    'Status',
                ]);

                foreach ($partners as $index => $p) {
                    $regDate = $p->registration_date 
                        ? \Carbon\Carbon::parse($p->registration_date)->format('Y-m-d') 
                        : ($p->created_at ? $p->created_at->format('Y-m-d') : '-');

                    fputcsv($file, [
                        $index + 1,
                        $p->mitra_id,
                        $p->full_name,
                        $p->user?->email ?? $p->email ?? '-',
                        strtoupper($p->partner_role),
                        $p->group_name ?? '-',
                        $p->base_hourly_rate ?? 0,
                        $p->has_headstrap ? 'Sudah' : 'Belum',
                        $p->whatsapp_number ? "'" . $p->whatsapp_number : '-',
                        $p->bank_name ?? '-',
                        $p->bank_account_number ? "'" . $p->bank_account_number : '-',
                        $p->bank_account_owner ?? '-',
                        $p->mitraParent?->full_name ?? '-',
                        $p->recruiter?->full_name ?? '-',
                        $p->is_client_registered ? 'Registered' : 'Unregistered',
                        $regDate,
                        strtoupper($p->status),
                    ]);
                }
                fclose($file);
            }, $filename, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Cache-Control' => 'no-store, no-cache',
            ]);
        }

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Mitra & Worker');

        $headers = [
            'No',
            'ID Vendor',
            'Nama Lengkap',
            'Email',
            'Peran',
            'Grup',
            'Tarif per Jam (IDR)',
            'Headstrap',
            'No WhatsApp',
            'Nama Bank',
            'Nomor Rekening',
            'Nama Pemilik Rekening',
            'Vendor Atasan',
            'Rekruter',
            'Registrasi Klien',
            'Tanggal Daftar',
            'Status',
        ];

        $sheet->fromArray($headers, null, 'A1');

        $headerRange = 'A1:Q1';
        $sheet->getStyle($headerRange)->getFont()->setBold(true);
        $sheet->getStyle($headerRange)->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFF1F5F9');

        $row = 2;
        foreach ($partners as $index => $p) {
            $regDate = $p->registration_date 
                ? \Carbon\Carbon::parse($p->registration_date)->format('Y-m-d') 
                : ($p->created_at ? $p->created_at->format('Y-m-d') : '-');

            $sheet->setCellValue("A{$row}", $index + 1);
            $sheet->setCellValue("B{$row}", $p->mitra_id);
            $sheet->setCellValue("C{$row}", $p->full_name);
            $sheet->setCellValue("D{$row}", $p->user?->email ?? $p->email ?? '-');
            $sheet->setCellValue("E{$row}", strtoupper($p->partner_role));
            $sheet->setCellValue("F{$row}", $p->group_name ?? '-');
            $sheet->setCellValue("G{$row}", (float)($p->base_hourly_rate ?? 0));
            $sheet->setCellValue("H{$row}", $p->has_headstrap ? 'Sudah' : 'Belum');
            $sheet->setCellValueExplicit("I{$row}", (string)($p->whatsapp_number ?? '-'), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue("J{$row}", $p->bank_name ?? '-');
            $sheet->setCellValueExplicit("K{$row}", (string)($p->bank_account_number ?? '-'), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue("L{$row}", $p->bank_account_owner ?? '-');
            $sheet->setCellValue("M{$row}", $p->mitraParent?->full_name ?? '-');
            $sheet->setCellValue("N{$row}", $p->recruiter?->full_name ?? '-');
            $sheet->setCellValue("O{$row}", $p->is_client_registered ? 'Registered' : 'Unregistered');
            $sheet->setCellValue("P{$row}", $regDate);
            $sheet->setCellValue("Q{$row}", strtoupper($p->status));

            $row++;
        }

        foreach (range('A', 'Q') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xlsx');
        $filename = 'data_mitra_worker_' . date('Y-m-d_H-i-s') . '.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Build query for partners/workers list using all active request filters.
     */
    protected function buildFilteredPartnersQuery(Request $request)
    {
        $search = $request->input('search');
        $role = $request->input('role');
        $status = $request->input('status');
        $group = $request->input('group');
        $workerType = $request->input('worker_type');

        // Column-Specific Filters
        $mitraId = $request->input('mitra_id');
        $fullName = $request->input('full_name');
        $hourlyRate = $request->input('hourly_rate');
        $headstrap = $request->input('headstrap');
        $whatsapp = $request->input('whatsapp');
        $bankAccountNumber = $request->input('bank_account_number');
        $mitraParent = $request->input('mitra_parent');
        $recruiterParent = $request->input('recruiter_parent');
        $clientRegistered = $request->input('client_registered');

        return Partner::query()
            ->with(['mitraParent', 'recruiter', 'user', 'workers.user', 'recruitedWorkers.user'])
            ->withMax('videoWorkReports', 'submission_date')
            ->when($search, function ($query, $search) {
                $numericSearch = preg_replace('/[^0-9]/', '', $search);
                $query->where(function ($q) use ($search, $numericSearch) {
                    $q->where('full_name', 'like', "%{$search}%")
                        ->orWhere('mitra_id', 'like', "%{$search}%")
                        ->orWhere('whatsapp_number', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('bank_account_number', 'like', "%{$search}%");

                    if (!empty($numericSearch) && strlen($numericSearch) >= 4) {
                        $q->orWhere('bank_account_number', 'like', "%{$numericSearch}%")
                          ->orWhereRaw("REPLACE(REPLACE(bank_account_number, '-', ''), ' ', '') LIKE ?", ["%{$numericSearch}%"]);
                    }
                });
            })
            ->when($role, function ($query, $role) {
                $query->where('partner_role', $role);
            })
            ->when($workerType, function ($query, $workerType) {
                if ($workerType === 'langsung') {
                    $query->whereNull('mitra_parent_id')
                          ->whereNull('recruiter_partner_id');
                } elseif ($workerType === 'mitra') {
                    $query->whereNotNull('mitra_parent_id');
                } elseif ($workerType === 'rekruter') {
                    $query->whereNotNull('recruiter_partner_id');
                }
            })
            ->when($status, function ($query, $status) {
                if ($status === 'active') {
                    // Pernah aktif = pernah kirim laporan (sepanjang waktu)
                    $query->whereHas('videoWorkReports');
                } elseif ($status === 'inactive') {
                    // Belum pernah aktif = belum pernah kirim laporan
                    $query->whereDoesntHave('videoWorkReports');
                } else {
                    $query->where('status', $status);
                }
            })
            ->when($group, function ($query, $group) {
                $query->where('group_name', $group);
            })
            ->when($mitraId, function ($query, $mitraId) {
                $query->where('mitra_id', 'like', "%{$mitraId}%");
            })
            ->when($fullName, function ($query, $fullName) {
                $query->where('full_name', 'like', "%{$fullName}%");
            })
            ->when($hourlyRate, function ($query, $hourlyRate) {
                $query->where('base_hourly_rate', $hourlyRate);
            })
            ->when($headstrap !== null && $headstrap !== '', function ($query) use ($headstrap) {
                $query->where('has_headstrap', $headstrap === 'yes' ? 1 : 0);
            })
            ->when($whatsapp, function ($query, $whatsapp) {
                $query->where('whatsapp_number', 'like', "%{$whatsapp}%");
            })
            ->when($bankAccountNumber, function ($query, $bankAccountNumber) {
                $clean = preg_replace('/[^0-9]/', '', $bankAccountNumber);
                $query->where(function ($q) use ($bankAccountNumber, $clean) {
                    $q->where('bank_account_number', 'like', "%{$bankAccountNumber}%");
                    if (!empty($clean) && strlen($clean) >= 3) {
                        $q->orWhere('bank_account_number', 'like', "%{$clean}%")
                          ->orWhereRaw("REPLACE(REPLACE(bank_account_number, '-', ''), ' ', '') LIKE ?", ["%{$clean}%"]);
                    }
                });
            })
            ->when($mitraParent, function ($query, $mitraParent) {
                $query->where('mitra_parent_id', $mitraParent);
            })
            ->when($recruiterParent, function ($query, $recruiterParent) {
                $query->where('recruiter_partner_id', $recruiterParent);
            })
            ->when($clientRegistered !== null && $clientRegistered !== '', function ($query) use ($clientRegistered) {
                $query->where('is_client_registered', $clientRegistered === 'yes' ? 1 : 0);
            })
            ->orderBy('mitra_id', 'asc');
    }
}
