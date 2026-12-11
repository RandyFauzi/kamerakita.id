<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Partner;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request with professional grade security.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'], // Enforce letters only for names
            'username' => ['required', 'string', 'lowercase', 'max:50', 'alpha_dash', function ($attribute, $value, $fail) {
                if (User::where('email', $value . '@kamerakitaid.site')->exists()) {
                    $fail('Username ini sudah digunakan.');
                }
            }],
            'password' => [
                'required',
                'confirmed',
                Rules\Password::min(8)
            ],
            'activation_code' => ['required', 'string', 'exists:activation_codes,code'],
            // Referral code is optional; if provided it must match an existing Mitra/Rekruter referral_code
            'referral_code' => ['nullable', 'string', 'exists:partners,referral_code'],
        ], [
            'name.regex' => 'Nama hanya boleh mengandung huruf dan spasi.',
            'username.alpha_dash' => 'Username hanya boleh mengandung huruf, angka, strip, atau garis bawah.',
            'password.min' => 'Kata sandi minimal harus 8 karakter.',
            'activation_code.required' => 'Kode aktivasi wajib diisi.',
            'activation_code.exists' => 'Kode aktivasi tidak valid atau tidak terdaftar di sistem.',
            'referral_code.exists' => 'Kode referral tidak valid. Pastikan kode yang Anda masukkan benar.',
        ]);

        $actCode = \App\Models\ActivationCode::where('code', $request->activation_code)->first();
        $groupName = $actCode ? $actCode->group_name : 'Group A';

        // Look up the recruiter (Mitra/Rekruter) by their referral code
        $recruiterPartner = null;
        if ($request->filled('referral_code')) {
            $recruiterPartner = Partner::where('referral_code', $request->referral_code)->first();
        }

        if ($recruiterPartner?->partner_role === Partner::ROLE_MAIN_ACCOUNT && ! app(\App\Services\MainAccountMode::class)->enabled()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['referral_code' => 'Kode referral tidak valid.']);
        }

        $isCommercialActivation = $actCode && $actCode->isCommercialBusinessOwner();
        $isUnderTeamParent = ($recruiterPartner && $recruiterPartner->isTeamParent());
        $isUnderBusinessOwner = ($recruiterPartner && $recruiterPartner->isBusinessOwner());

        if ($isCommercialActivation) {
            $partnerRole = Partner::ROLE_BUSINESS_OWNER;
            $projectTrack = Partner::TRACK_COMMERCIAL;
            $bypassBank = false;
            $baseHourlyRate = Partner::BUSINESS_OWNER_COMMISSION_HOURLY_RATE_IDR;
        } else {
            $partnerRole = Partner::ROLE_WORKER;
            $projectTrack = $isUnderBusinessOwner ? Partner::TRACK_COMMERCIAL : Partner::TRACK_HOUSEHOLD;
            $bypassBank = $isUnderTeamParent && $recruiterPartner->bypassesWorkerBankOnboarding();
            $baseHourlyRate = $isUnderTeamParent
                ? $recruiterPartner->subWorkerHourlyRate()
                : ($recruiterPartner ? Partner::MITRA_WORKER_HOURLY_RATE_IDR : Partner::DEFAULT_WORKER_HOURLY_RATE_IDR);
        }

        // Construct the internal email address
        $internalEmail = $request->username . '@kamerakitaid.site';

        $user = User::create([
            'name' => $request->name,
            'email' => $internalEmail,
            'password' => Hash::make($request->password),
            'role' => 'worker', // Default role
            'has_completed_onboarding' => $bypassBank,
            'tos_accepted_at' => $bypassBank ? now() : null,
        ]);

        // Auto-generate next KMK-XXX code
        $nextMitraId = \App\Models\Partner::nextMitraId();

        // Auto-create partner profile for the new user
        \App\Models\Partner::create([
            'partner_role' => $partnerRole,
            'project_track' => $projectTrack,
            'business_id' => (! $isCommercialActivation && $isUnderBusinessOwner) ? $recruiterPartner->business_id : null,
            'mitra_id' => $nextMitraId,
            'full_name' => $user->name,
            'whatsapp_number' => '08' . rand(100000000, 999999999),
            'email' => $internalEmail,
            'has_headstrap' => false,
            'status' => 'active',
            'group_name' => $groupName,
            'base_hourly_rate' => $baseHourlyRate,
            'user_id' => $user->id,
            // Link to recruiter if a valid referral code was provided
            'recruiter_partner_id' => $recruiterPartner ? $recruiterPartner->id : null,
            // Jika yang mengundang adalah Mitra/Main Account/Business Owner, otomatis jadikan sebagai atasannya
            'mitra_parent_id' => $isUnderTeamParent ? $recruiterPartner->id : null,
            // Otomatis isi rekening dari Mitra/Business Owner jika bypass onboarding rekening aktif
            'bank_name' => $bypassBank ? $recruiterPartner->bank_name : null,
            'bank_account_number' => $bypassBank ? $recruiterPartner->bank_account_number : null,
            'bank_account_owner' => $bypassBank ? $recruiterPartner->bank_account_owner : null,
            'payment_method' => $bypassBank ? ($recruiterPartner->payment_method ?: 'bank_transfer') : null,
            'airtm_username' => $bypassBank ? $recruiterPartner->airtm_username : null,
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }

    /**
     * Display the dedicated Business Owner registration view.
     */
    public function createBusinessOwner(Request $request): View
    {
        return view('auth.register-business-owner', [
            'prefillRef' => $request->query('ref', ''),
        ]);
    }

    /**
     * Register a new Business Owner (Commercial Narrated Hands-On track).
     */
    public function storeBusinessOwner(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'lowercase', 'max:50', 'alpha_dash', function ($attribute, $value, $fail) {
                if (User::where('email', $value . '@kamerakitaid.site')->exists()) {
                    $fail('Username ini sudah digunakan.');
                }
            }],
            'password' => ['required', 'confirmed', Rules\Password::min(8)],
            'referral_code' => ['nullable', 'string', 'exists:partners,referral_code'],
        ], [
            'username.alpha_dash' => 'Username hanya boleh mengandung huruf, angka, strip, atau garis bawah.',
            'password.min' => 'Kata sandi minimal harus 8 karakter.',
            'referral_code.exists' => 'Kode referral Mitra tidak valid.',
        ]);

        $mitraPartner = null;
        if ($request->filled('referral_code')) {
            $candidate = Partner::where('referral_code', $request->referral_code)->first();
            if ($candidate && $candidate->isMitra()) {
                $mitraPartner = $candidate;
            }
        }

        $internalEmail = $request->username . '@kamerakitaid.site';

        $user = User::create([
            'name' => $request->name,
            'email' => $internalEmail,
            'password' => Hash::make($request->password),
            'role' => 'worker',
            'has_completed_onboarding' => false,
        ]);

        Partner::create([
            'partner_role' => Partner::ROLE_BUSINESS_OWNER,
            'project_track' => Partner::TRACK_COMMERCIAL,
            'mitra_id' => Partner::nextMitraId(),
            'full_name' => $user->name,
            'whatsapp_number' => '08' . rand(100000000, 999999999),
            'email' => $internalEmail,
            'status' => Partner::STATUS_ACTIVE,
            'group_name' => 'COMMERCIAL',
            'base_hourly_rate' => Partner::BUSINESS_OWNER_COMMISSION_HOURLY_RATE_IDR,
            'user_id' => $user->id,
            'recruiter_partner_id' => $mitraPartner?->id,
            'mitra_parent_id' => $mitraPartner?->id,
        ]);

        event(new Registered($user));
        Auth::login($user);

        return redirect(route('onboarding.start', absolute: false));
    }
}
