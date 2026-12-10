<?php

namespace App\Http\Controllers;

use App\Models\VideoWorkReport;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use App\Models\Partner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class VendorController extends Controller
{
    private function requireTeamParentPartner(): Partner
    {
        $partner = Auth::user()?->partner;

        if (!$partner || !$partner->isTeamParent()) {
            abort(403, 'Unauthorized access.');
        }

        return $partner;
    }

    public function qcTracker(Request $request)
    {
        $partner = $this->requireTeamParentPartner();

        $query = VideoWorkReport::with(['partner.user'])
            ->whereHas('partner', function ($q) use ($partner) {
                $q->where('mitra_parent_id', $partner->id);
            });

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('partner', function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                  ->orWhere('mitra_id', 'like', "%{$search}%");
            });
        }

        if ($request->filled('start_date')) {
            $query->whereDate('submission_date', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('submission_date', '<=', $request->end_date);
        }

        if ($request->filled('status')) {
            $query->where('qc_status', $request->status);
        }

        $baseQuery = clone $query;
        $stats = [
            'total_reports' => $baseQuery->count(),
            'total_submitted' => (clone $baseQuery)->sum('submitted_duration_minutes'),
            'total_approved' => (clone $baseQuery)->where('qc_status', 'approved')->sum('approved_duration_minutes'),
            'total_pending' => (clone $baseQuery)->whereIn('qc_status', ['pending', 'on_review'])->sum('submitted_duration_minutes'),
        ];

        $reports = $query->orderBy('updated_at', 'desc')
            ->paginate(20)
            ->withQueryString();

        return view('vendor.qc_tracker', compact('reports', 'stats'));
    }

    public function payments(Request $request)
    {
        $partner = $this->requireTeamParentPartner();

        $approvedReports = VideoWorkReport::with('partner')
            ->whereHas('partner', function ($query) use ($partner) {
                $query->where('mitra_parent_id', $partner->id);
            })
            ->where('qc_status', 'approved')
            ->orderBy('submission_date', 'desc')
            ->get();

        $vendorRatePerHour = $partner->subWorkerHourlyRate() + $partner->teamCommissionHourlyRate();
        $vendorRatePerMinute = $vendorRatePerHour / 60;

        $totalApprovedMinutes = $approvedReports->sum('approved_duration_minutes');
        $totalEstimatedRevenue = $totalApprovedMinutes * $vendorRatePerMinute;

        $paidReports = $approvedReports->where('payment_status', 'paid');
        $unpaidReports = $approvedReports->where('payment_status', 'unpaid');

        $totalPaid = $paidReports->sum('approved_duration_minutes') * $vendorRatePerMinute;
        $totalUnpaid = $unpaidReports->sum('approved_duration_minutes') * $vendorRatePerMinute;

        return view('vendor.payments', compact(
            'partner',
            'vendorRatePerHour',
            'approvedReports',
            'totalApprovedMinutes',
            'totalEstimatedRevenue',
            'totalPaid',
            'totalUnpaid'
        ));
    }

    public function workers(Request $request, \App\Services\CalculatePartnerMetricsService $metricsService)
    {
        $partner = $this->requireTeamParentPartner();

        // Auto-generate referral code if parent doesn't have one
        if (empty($partner->referral_code)) {
            $partner->referral_code = 'REF-' . strtoupper(str_replace('-', '', $partner->mitra_id)) . '-' . strtoupper(\Illuminate\Support\Str::random(4));
            $partner->save();
        }

        $metrics = $metricsService->getMitraMetrics($partner);

        return view('vendor.workers', compact('metrics', 'partner'));
    }

    public function storeWorker(Request $request)
    {
        $partner = $this->requireTeamParentPartner();

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'regex:/^[a-zA-Z0-9._-]+$/'],
            'whatsapp_number' => ['required', 'string', 'max:20'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, strip, atau underscore tanpa spasi.',
        ]);

        $generatedEmail = strtolower(trim($request->username)).'@kamerakitaid.site';

        // Check if the generated email already exists (just to be safe)
        if (User::where('email', $generatedEmail)->exists()) {
            return redirect()->back()->withErrors(['username' => 'Username ini sudah digunakan, silakan pilih yang lain.'])->withInput();
        }

        $bypassBank = $partner->bypassesWorkerBankOnboarding();
        $subWorkerRate = $partner->subWorkerHourlyRate();

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            try {
                DB::transaction(function () use ($request, $generatedEmail, $bypassBank, $partner, $subWorkerRate) {
                    $newUser = User::create([
                        'name' => $request->name,
                        'email' => $generatedEmail,
                        'password' => Hash::make($request->password),
                        'role' => 'worker',
                        'email_verified_at' => now(),
                        'has_completed_onboarding' => $bypassBank,
                        'tos_accepted_at' => $bypassBank ? now() : null,
                    ]);

                    $nextMitraId = Partner::nextMitraId();

                    Partner::create([
                        'partner_role' => Partner::ROLE_WORKER,
                        'mitra_id' => $nextMitraId,
                        'full_name' => $newUser->name,
                        'whatsapp_number' => $request->whatsapp_number,
                        'email' => $generatedEmail,
                        'has_headstrap' => false,
                        'status' => 'active',
                        'group_name' => $partner->group_name ?? 'Group A',
                        'base_hourly_rate' => $subWorkerRate,
                        'user_id' => $newUser->id,
                        'mitra_parent_id' => $partner->id,
                        'recruiter_partner_id' => $partner->id,
                        'bank_name' => $bypassBank ? $partner->bank_name : null,
                        'bank_account_number' => $bypassBank ? $partner->bank_account_number : null,
                        'bank_account_owner' => $bypassBank ? $partner->bank_account_owner : null,
                        'payment_method' => $bypassBank ? ($partner->payment_method ?: 'bank_transfer') : null,
                        'airtm_username' => $bypassBank ? $partner->airtm_username : null,
                    ]);
                });
                break;
            } catch (UniqueConstraintViolationException $exception) {
                // Retry only ID collisions; the transaction also rolls back the new user.
                if ($attempt === 5 || ! str_contains($exception->getMessage(), 'partners_mitra_id_unique') && ! str_contains($exception->getMessage(), 'partners.mitra_id')) {
                    throw $exception;
                }
            }
        }

        $successMessage = $partner->isMainAccount()
            ? 'Sub-akun baru berhasil didaftarkan dengan Email: '.$generatedEmail.' (Tarif Rp'.number_format($subWorkerRate, 0, ',', '.').'/jam) dan masuk ke Main Account Anda!'
            : 'Worker baru berhasil didaftarkan dengan Email: '.$generatedEmail.' dan masuk ke tim Anda!';

        return redirect()->back()->with('success', $successMessage);
    }

    public function updateWorker(Request $request, $id)
    {
        $partner = $this->requireTeamParentPartner();

        // Find the partner to edit (the worker)
        $workerPartner = \App\Models\Partner::where('id', $id)
            ->where('mitra_parent_id', $partner->id)
            ->where('partner_role', 'worker')
            ->firstOrFail();

        $workerUser = $workerPartner->user;

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'whatsapp_number' => ['required', 'string', 'max:20'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account_number' => ['nullable', 'string', 'max:50'],
            'bank_account_owner' => ['nullable', 'string', 'max:100'],
        ];

        if ($request->filled('password')) {
            $rules['password'] = ['required', 'confirmed', \Illuminate\Validation\Rules\Password::min(8)];
        }

        $request->validate($rules);

        // Update User
        $workerUser->name = $request->name;
        if ($request->filled('password')) {
            $workerUser->password = \Illuminate\Support\Facades\Hash::make($request->password);
        }
        $workerUser->save();

        // Update Partner
        $workerPartner->full_name = $request->name;
        $workerPartner->whatsapp_number = $request->whatsapp_number;
        
        if ($request->has('bank_name')) {
            $workerPartner->bank_name = $request->bank_name;
        }
        if ($request->has('bank_account_number')) {
            $workerPartner->bank_account_number = $request->bank_account_number;
        }
        if ($request->has('bank_account_owner')) {
            $workerPartner->bank_account_owner = $request->bank_account_owner;
        }
        
        $workerPartner->save();

        return redirect()->back()->with('success', 'Data worker ' . $workerUser->name . ' berhasil diperbarui!');
    }

    public function toggleWorkerBankBypass(Request $request)
    {
        $partner = $this->requireTeamParentPartner();

        $currentStatus = $partner->bypassesWorkerBankOnboarding();
        $newStatus = $request->has('bypass') ? $request->boolean('bypass') : !$currentStatus;

        $partner->update([
            'bypass_worker_bank_onboarding' => $newStatus,
        ]);

        $parentLabel = $partner->roleLabel();
        $statusText = $newStatus 
            ? "Aktif (Pencairan worker disalurkan terpusat via rekening {$parentLabel}, onboarding rekening worker dibypass)" 
            : 'Nonaktif (Worker tim wajib mengisi data rekening pribadi masing-masing saat proses onboarding)';

        return redirect()->back()->with('success', 'Pengaturan sistem rekening worker berhasil diperbarui: ' . $statusText);
    }

    public function businesses(\App\Services\BusinessService $businessService)
    {
        $partner = $this->requireTeamParentPartner();
        if (! $partner->isMitra()) {
            abort(403, 'Hanya Mitra yang dapat mengelola Bisnis Komersil.');
        }

        $data = $businessService->getMitraBusinessesData($partner);

        return view('vendor.businesses', [
            'partner' => $partner,
            'businesses' => $data['businesses'],
            'summary' => $data['summary'],
        ]);
    }

    public function storeBusinessOwner(Request $request)
    {
        $mitra = $this->requireTeamParentPartner();
        if (! $mitra->isMitra()) {
            abort(403, 'Hanya Mitra yang dapat menambahkan Business Owner.');
        }

        $validated = $request->validate([
            'owner_name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'lowercase', 'max:50', 'alpha_dash', function ($attribute, $value, $fail) {
                if (User::where('email', $value . '@kamerakitaid.site')->exists()) {
                    $fail('Username ini sudah digunakan.');
                }
            }],
            'whatsapp_number' => ['required', 'string', 'min:6', 'max:20'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'business_name' => ['required', 'string', 'max:255'],
            'business_category' => ['required', 'string', 'in:' . implode(',', array_keys(\App\Models\Business::CATEGORIES))],
            'province' => ['required', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:120'],
            'full_address' => ['required', 'string', 'min:5', 'max:1000'],
            'allowed_activity_groups' => ['required', 'array', 'min:1'],
            'allowed_activity_groups.*' => ['string', 'in:' . implode(',', array_keys(\App\Models\Business::ACTIVITY_GROUPS))],
        ]);

        $internalEmail = $validated['username'] . '@kamerakitaid.site';
        $normalizedPhone = \App\Helpers\PhoneHelper::normalize($validated['whatsapp_number'], 'ID');

        DB::transaction(function () use ($mitra, $validated, $internalEmail, $normalizedPhone) {
            $user = User::create([
                'name' => trim($validated['owner_name']),
                'email' => $internalEmail,
                'password' => Hash::make($validated['password']),
                'role' => 'worker',
                'has_completed_onboarding' => true,
                'tos_accepted_at' => now(),
            ]);

            $ownerPartner = Partner::create([
                'partner_role' => Partner::ROLE_BUSINESS_OWNER,
                'project_track' => Partner::TRACK_COMMERCIAL,
                'mitra_parent_id' => $mitra->id,
                'recruiter_partner_id' => $mitra->id,
                'mitra_id' => Partner::nextMitraId(),
                'full_name' => $user->name,
                'whatsapp_number' => $normalizedPhone,
                'email' => $internalEmail,
                'country_code' => 'ID',
                'status' => Partner::STATUS_ACTIVE,
                'group_name' => 'COMMERCIAL',
                'base_hourly_rate' => Partner::BUSINESS_OWNER_COMMISSION_HOURLY_RATE_IDR,
                'user_id' => $user->id,
                'province' => trim($validated['province']),
                'city' => trim($validated['city']),
                'full_address' => trim($validated['full_address']),
                'commercial_consent_signed_at' => now(),
            ]);

            $business = \App\Models\Business::create([
                'code' => \App\Models\Business::nextCode(),
                'owner_partner_id' => $ownerPartner->id,
                'mitra_partner_id' => $mitra->id,
                'business_name' => trim($validated['business_name']),
                'business_category' => $validated['business_category'],
                'legal_entity_type' => 'perorangan',
                'pic_name' => $ownerPartner->full_name,
                'pic_phone' => $normalizedPhone,
                'province' => trim($validated['province']),
                'city' => trim($validated['city']),
                'full_address' => trim($validated['full_address']),
                'allowed_activity_groups' => array_values($validated['allowed_activity_groups']),
                'site_permission_signed_at' => now(),
                'site_permission_signer_name' => $ownerPartner->full_name,
                'verification_status' => 'approved',
                'verified_at' => now(),
            ]);

            $ownerPartner->update(['business_id' => $business->id]);
        });

        return back()->with('success', 'Business Owner & Lokasi Bisnis Komersil berhasil ditambahkan.');
    }
}
