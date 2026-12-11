<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Partner;
use App\Models\User;
use App\Services\BusinessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class BusinessOwnerController extends Controller
{
    private function requireBusinessOwner(): array
    {
        $partner = Auth::user()?->partner;
        if (! $partner || ! $partner->isBusinessOwner()) {
            abort(403, 'Unauthorized access.');
        }

        $business = $partner->business ?? $partner->ownedBusinesses()->first();
        if (! $business) {
            abort(404, 'Data bisnis belum tersedia. Silakan selesaikan onboarding.');
        }

        return [$partner, $business];
    }

    public function workers(BusinessService $service): View
    {
        [$partner, $business] = $this->requireBusinessOwner();
        $data = $service->getBusinessDashboardData($business);

        return view('business.workers', [
            'partner' => $partner,
            'business' => $business,
            'workers' => $data['workers'],
            'summary' => $data['summary'],
        ]);
    }

    public function storeWorker(Request $request): RedirectResponse
    {
        [$ownerPartner, $business] = $this->requireBusinessOwner();

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'lowercase', 'max:50', 'alpha_dash', function ($attribute, $value, $fail) {
                if (User::where('email', $value . '@kamerakitaid.site')->exists()) {
                    $fail('Username ini sudah digunakan.');
                }
            }],
            'whatsapp_number' => ['required', 'string', 'min:6', 'max:20'],
            'narration_language' => ['required', 'in:id,en'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $internalEmail = $validated['username'] . '@kamerakitaid.site';
        $normalizedPhone = \App\Helpers\PhoneHelper::normalize($validated['whatsapp_number'], 'ID');

        DB::transaction(function () use ($ownerPartner, $business, $validated, $internalEmail, $normalizedPhone) {
            $bypassBank = $ownerPartner->bypassesWorkerBankOnboarding();

            $user = User::create([
                'name' => trim($validated['full_name']),
                'email' => $internalEmail,
                'password' => Hash::make($validated['password']),
                'role' => 'worker',
                'has_completed_onboarding' => $bypassBank,
                'tos_accepted_at' => $bypassBank ? now() : null,
            ]);

            Partner::create([
                'partner_role' => Partner::ROLE_WORKER,
                'project_track' => Partner::TRACK_COMMERCIAL,
                'narration_language' => $validated['narration_language'],
                'business_id' => $business->id,
                'mitra_parent_id' => $ownerPartner->id,
                'recruiter_partner_id' => $ownerPartner->id,
                'mitra_id' => Partner::nextMitraId(),
                'full_name' => $user->name,
                'whatsapp_number' => $normalizedPhone,
                'email' => $internalEmail,
                'country_code' => 'ID',
                'status' => Partner::STATUS_ACTIVE,
                'group_name' => 'COMMERCIAL',
                'base_hourly_rate' => Partner::COMMERCIAL_WORKER_HOURLY_RATE_IDR,
                'user_id' => $user->id,
                'province' => $business->province,
                'city' => $business->city,
                'district' => $business->district,
                'full_address' => $business->full_address,
                'latitude' => $business->latitude,
                'longitude' => $business->longitude,
                'gps_accuracy_meters' => $business->gps_accuracy_meters,
                'gps_captured_at' => now(),
                'bank_name' => $bypassBank ? $ownerPartner->bank_name : null,
                'bank_account_number' => $bypassBank ? $ownerPartner->bank_account_number : null,
                'bank_account_owner' => $bypassBank ? $ownerPartner->bank_account_owner : null,
                'payment_method' => $bypassBank ? ($ownerPartner->payment_method ?: 'bank_transfer') : null,
            ]);
        });

        return back()->with('success', 'Kontributor komersil berhasil ditambahkan ke ' . $business->business_name . '.');
    }

    public function toggleWorkerStatus(string $id): RedirectResponse
    {
        [$ownerPartner, $business] = $this->requireBusinessOwner();

        $worker = Partner::query()
            ->where('id', $id)
            ->where('business_id', $business->id)
            ->where('partner_role', Partner::ROLE_WORKER)
            ->firstOrFail();

        $worker->update([
            'status' => $worker->status === Partner::STATUS_ACTIVE
                ? Partner::STATUS_SUSPENDED
                : Partner::STATUS_ACTIVE,
        ]);

        return back()->with('success', "Status kontributor {$worker->full_name} diperbarui.");
    }

    public function updateBusinessProfile(Request $request): RedirectResponse
    {
        [$ownerPartner, $business] = $this->requireBusinessOwner();

        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:255'],
            'business_category' => ['required', 'string', 'in:' . implode(',', array_keys(Business::CATEGORIES))],
            'operating_hours' => ['nullable', 'string', 'max:120'],
            'allowed_activity_groups' => ['required', 'array', 'min:1'],
            'allowed_activity_groups.*' => ['string', 'in:' . implode(',', array_keys(Business::ACTIVITY_GROUPS))],
        ]);

        $business->update([
            'business_name' => trim($data['business_name']),
            'business_category' => $data['business_category'],
            'operating_hours' => $data['operating_hours'] ?? null,
            'allowed_activity_groups' => array_values($data['allowed_activity_groups']),
        ]);

        return back()->with('success', 'Profil bisnis berhasil diperbarui.');
    }
}
