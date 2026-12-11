<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Partner;
use Carbon\Carbon;

class OnboardingController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        if ($user->has_completed_onboarding) {
            return redirect()->route('dashboard'); // atau rute utama worker
        }
        
        $partner = Partner::where('user_id', $user->id)->first();
        if ($partner && $partner->isBusinessOwner()) {
            return view('onboarding.wizard', compact('partner'));
        }

        $mitra = $partner?->effectiveTeamParent();
        if ($mitra?->bypassesWorkerBankOnboarding()) {
            if (empty($partner->bank_account_number) && !empty($mitra->bank_account_number)) {
                $partner->update([
                    'bank_name' => $mitra->bank_name,
                    'bank_account_number' => $mitra->bank_account_number,
                    'bank_account_owner' => $mitra->bank_account_owner,
                    'payment_method' => $mitra->payment_method ?: 'bank_transfer',
                    'airtm_username' => $mitra->airtm_username,
                ]);
            }
            $user->update([
                'has_completed_onboarding' => true,
                'tos_accepted_at' => $user->tos_accepted_at ?: now(),
            ]);
            return redirect()->route('dashboard');
        }

        return view('onboarding.wizard', compact('partner'));
    }

    public function save(Request $request)
    {
        $user = auth()->user();
        
        if ($user->has_completed_onboarding) {
            return redirect()->route('dashboard');
        }

        $partner = Partner::where('user_id', $user->id)->first();
        $mitra = $partner?->effectiveTeamParent();
        if ($mitra?->bypassesWorkerBankOnboarding()) {
            if (empty($partner->bank_account_number) && !empty($mitra->bank_account_number)) {
                $partner->update([
                    'bank_name' => $mitra->bank_name,
                    'bank_account_number' => $mitra->bank_account_number,
                    'bank_account_owner' => $mitra->bank_account_owner,
                    'payment_method' => $mitra->payment_method ?: 'bank_transfer',
                    'airtm_username' => $mitra->airtm_username,
                ]);
            }
            $user->update([
                'has_completed_onboarding' => true,
                'tos_accepted_at' => $user->tos_accepted_at ?: now(),
            ]);
            return redirect()->route('dashboard');
        }

        $countryCode = $request->input('country_code', 'ID');
        $validCountries = array_keys(config('countries'));

        if (!in_array($countryCode, $validCountries)) {
            return back()->withErrors(['country_code' => 'Negara tidak valid.']);
        }

        $rules = [
            'country_code' => 'required|string|size:2',
            'whatsapp_number' => 'required|string|min:6|max:20',
            'province' => 'required|string|max:120',
            'city' => 'required|string|max:120',
            'district' => 'nullable|string|max:120',
            'full_address' => 'required|string|min:5|max:1000',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'gps_accuracy_meters' => 'nullable|numeric|min:0',
            'tos_accepted' => 'required|accepted',
        ];

        $messages = [
            'tos_accepted.accepted' => 'Anda wajib menyetujui Syarat dan Ketentuan untuk melanjutkan.',
            'whatsapp_number.required' => 'Nomor WhatsApp wajib diisi.',
            'province.required' => 'Provinsi wajib diisi.',
            'city.required' => 'Kota/Kabupaten wajib diisi.',
            'full_address.required' => 'Detail alamat rumah wajib diisi.',
            'latitude.required' => 'Lokasi GPS wajib diaktifkan untuk melanjutkan pendaftaran.',
            'longitude.required' => 'Lokasi GPS wajib diaktifkan untuk melanjutkan pendaftaran.',
            'bank_name.required' => 'Pilih bank dari daftar.',
            'bank_account_number.required' => 'Nomor Rekening wajib diisi.',
            'bank_account_owner.required' => 'Nama Pemilik Rekening wajib diisi.',
            'airtm_username.required' => 'Username AirTM wajib diisi untuk pembayaran internasional.'
        ];

        if ($countryCode === 'ID') {
            $rules['payment_method'] = 'required|in:bank_transfer';
            $rules['bank_name'] = 'required|string';
            $rules['bank_account_number'] = 'required|string';
            $rules['bank_account_owner'] = 'required|string';
        } else {
            $rules['payment_method'] = 'required|in:airtm';
            $rules['airtm_username'] = 'required|string';
        }

        $request->validate($rules, $messages);

        $normalizedPhone = \App\Helpers\PhoneHelper::normalize($request->whatsapp_number, $countryCode);

        $partnerData = [
            'whatsapp_number' => $normalizedPhone,
            'country_code' => $countryCode,
            'payment_method' => $request->payment_method,
        ];

        if ($countryCode === 'ID') {
            $partnerData['bank_name'] = $request->bank_name;
            $partnerData['bank_account_number'] = $request->bank_account_number;
            $partnerData['bank_account_owner'] = $request->bank_account_owner;
            $partnerData['airtm_username'] = null;
        } else {
            $partnerData['airtm_username'] = $request->airtm_username;
            $partnerData['bank_name'] = null;
            $partnerData['bank_account_number'] = null;
            $partnerData['bank_account_owner'] = null;
        }

        DB::beginTransaction();
        try {
            // Simpan data ke tabel partners
            $partner = Partner::where('user_id', $user->id)->first();
            if ($partner) {
                $partner->update($partnerData);
            } else {
                $partnerData['user_id'] = $user->id;
                $partnerData['full_name'] = $user->name;
                $partnerData['email'] = $user->email;
                $partner = Partner::create($partnerData);
            }

            if ($partner->isCommercial()) {
                $partner->update([
                    'province' => trim((string) $request->input('province')),
                    'city' => trim((string) $request->input('city')),
                    'district' => $request->input('district') ? trim((string) $request->input('district')) : null,
                    'full_address' => trim((string) $request->input('full_address')),
                    'latitude' => round((float) $request->input('latitude'), 7),
                    'longitude' => round((float) $request->input('longitude'), 7),
                    'gps_accuracy_meters' => $request->input('gps_accuracy_meters'),
                    'gps_captured_at' => now(),
                    'commercial_consent_signed_at' => now(),
                ]);
            } else {
                app(\App\Services\HouseholdService::class)->assignPartnerToHousehold($partner, [
                    'province' => $request->input('province'),
                    'city' => $request->input('city'),
                    'district' => $request->input('district'),
                    'full_address' => $request->input('full_address'),
                    'latitude' => $request->input('latitude'),
                    'longitude' => $request->input('longitude'),
                    'accuracy_meters' => $request->input('gps_accuracy_meters'),
                ]);
            }

            // Tandai user sudah onboarding
            $user->has_completed_onboarding = true;
            $user->tos_accepted_at = Carbon::now();
            $user->save();

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Gagal menyimpan profil, silakan coba lagi.']);
        }

        return redirect()->route('dashboard')->with('success', 'Selamat datang! Terima kasih telah melengkapi data profil Anda.');
    }

    public function saveBusinessOwner(Request $request)
    {
        $user = auth()->user();
        if ($user->has_completed_onboarding) {
            return redirect()->route('dashboard');
        }

        $partner = Partner::where('user_id', $user->id)->firstOrFail();
        if (! $partner->isBusinessOwner()) {
            abort(403);
        }

        $request->merge([
            'nik' => preg_replace('/\s+/', '', (string) $request->input('nik')),
        ]);

        $data = $request->validate([
            'whatsapp_number' => ['required', 'string', 'min:6', 'max:20'],
            'nik' => ['nullable', 'string', 'digits:16'],
            'npwp' => ['nullable', 'string', 'max:32'],
            'business_name' => ['required', 'string', 'max:255'],
            'business_category' => ['required', 'string', 'in:' . implode(',', array_keys(\App\Models\Business::CATEGORIES))],
            'legal_entity_type' => ['required', 'string', 'in:' . implode(',', array_keys(\App\Models\Business::LEGAL_ENTITIES))],
            'nib_number' => ['nullable', 'string', 'max:64'],
            'operating_hours' => ['nullable', 'string', 'max:120'],
            'allowed_activity_groups' => ['required', 'array', 'min:1'],
            'allowed_activity_groups.*' => ['string', 'in:' . implode(',', array_keys(\App\Models\Business::ACTIVITY_GROUPS))],
            'province' => ['required', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:120'],
            'district' => ['nullable', 'string', 'max:120'],
            'full_address' => ['required', 'string', 'min:5', 'max:1000'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'gps_accuracy_meters' => ['nullable', 'numeric', 'min:0'],
            'bank_name' => ['required', 'string', 'max:100'],
            'bank_account_number' => ['required', 'string', 'max:50'],
            'bank_account_owner' => ['required', 'string', 'max:120'],
            'site_permission_accepted' => ['required', 'accepted'],
            'tos_accepted' => ['required', 'accepted'],
        ], [
            'nik.digits' => 'NIK wajib 16 digit.',
            'allowed_activity_groups.required' => 'Pilih minimal 1 grup aktivitas yang tersedia di tempat usaha Anda.',
            'latitude.required' => 'Lokasi GPS tempat usaha wajib diaktifkan.',
            'longitude.required' => 'Lokasi GPS tempat usaha wajib diaktifkan.',
            'site_permission_accepted.accepted' => 'Anda wajib menyetujui Izin Lokasi Tertulis (Site Permission) & Addendum 1618 Robotics.',
            'tos_accepted.accepted' => 'Anda wajib menyetujui Syarat & Ketentuan.',
        ]);

        $normalizedPhone = \App\Helpers\PhoneHelper::normalize($data['whatsapp_number'], 'ID');

        DB::transaction(function () use ($user, $partner, $data, $normalizedPhone, $request) {
            $lat = round((float) $data['latitude'], 7);
            $lng = round((float) $data['longitude'], 7);

            $business = \App\Models\Business::create([
                'code' => \App\Models\Business::nextCode(),
                'owner_partner_id' => $partner->id,
                'mitra_partner_id' => $partner->mitra_parent_id,
                'business_name' => trim($data['business_name']),
                'business_category' => $data['business_category'],
                'legal_entity_type' => $data['legal_entity_type'],
                'nib_number' => isset($data['nib_number']) ? trim((string) $data['nib_number']) : null,
                'pic_name' => $partner->full_name,
                'pic_phone' => $normalizedPhone,
                'province' => trim($data['province']),
                'city' => trim($data['city']),
                'district' => isset($data['district']) ? trim((string) $data['district']) : null,
                'full_address' => trim($data['full_address']),
                'latitude' => $lat,
                'longitude' => $lng,
                'gps_accuracy_meters' => $data['gps_accuracy_meters'] ?? null,
                'operating_hours' => $data['operating_hours'] ?? null,
                'allowed_activity_groups' => array_values($data['allowed_activity_groups']),
                'site_permission_signed_at' => now(),
                'site_permission_signer_name' => $partner->full_name,
                'site_permission_ip' => $request->ip(),
                'verification_status' => 'approved',
                'verified_at' => now(),
            ]);

            $partner->update([
                'project_track' => Partner::TRACK_COMMERCIAL,
                'business_id' => $business->id,
                'whatsapp_number' => $normalizedPhone,
                'nik' => ! empty($data['nik']) ? $data['nik'] : $partner->nik,
                'npwp' => ! empty($data['npwp']) ? $data['npwp'] : $partner->npwp,
                'country_code' => 'ID',
                'payment_method' => 'bank_transfer',
                'bank_name' => $data['bank_name'],
                'bank_account_number' => $data['bank_account_number'],
                'bank_account_owner' => $data['bank_account_owner'],
                'province' => trim($data['province']),
                'city' => trim($data['city']),
                'district' => isset($data['district']) ? trim((string) $data['district']) : null,
                'full_address' => trim($data['full_address']),
                'latitude' => $lat,
                'longitude' => $lng,
                'gps_accuracy_meters' => $data['gps_accuracy_meters'] ?? null,
                'gps_captured_at' => now(),
                'commercial_consent_signed_at' => now(),
            ]);

            $user->has_completed_onboarding = true;
            $user->tos_accepted_at = Carbon::now();
            $user->save();
        });

        return redirect()->route('dashboard')->with('success', 'Bisnis Anda berhasil terdaftar & langsung aktif! Anda sekarang dapat menambahkan kontributor komersil.');
    }
}
