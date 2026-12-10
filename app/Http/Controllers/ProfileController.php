<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;
use App\Services\StoreEvidenceImageService;
use App\Services\EvidenceFileBackupService;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        $request->user()->load('partner');

        return view('profile.edit', [
            'user' => $request->user(),
            'partner' => $request->user()->partner,
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        $user->fill([
            'name' => $validated['name'],
        ]);

        if ($request->hasFile('avatar')) {
            if ($user->avatar) {
                app(EvidenceFileBackupService::class)->delete($user->avatar);
                if (Storage::disk('evidence')->exists($user->avatar)) {
                    Storage::disk('evidence')->delete($user->avatar);
                } elseif (Storage::disk('public')->exists($user->avatar)) {
                    Storage::disk('public')->delete($user->avatar);
                }
            }
            
            $imageStorage = app(StoreEvidenceImageService::class);
            $path = $imageStorage->store($request->file('avatar'), 'avatars');
            app(EvidenceFileBackupService::class)->backup($path);

            $user->avatar = $path;
        }

        $user->save();

        if ($user->partner) {
            $partnerData = collect($validated)
                ->only([
                    'full_name',
                    'nik',
                    'whatsapp_number',
                    'full_address',
                    'province',
                    'city',
                    'district',
                    'country_code',
                    'payment_method',
                    'airtm_username',
                    'bank_name',
                    'bank_account_number',
                    'bank_account_owner',
                    'smartphone_type',
                    'has_headstrap',
                ])
                ->all();

            if (isset($validated['partner_email'])) {
                $partnerData['email'] = $validated['partner_email'];
            }

            $user->partner->update($partnerData);

            if (
                isset($validated['latitude'], $validated['longitude'])
                && $validated['latitude'] !== null
                && $validated['longitude'] !== null
                && ! empty($validated['city'])
                && ! empty($validated['full_address'])
            ) {
                app(\App\Services\HouseholdService::class)->assignPartnerToHousehold($user->partner, [
                    'province' => $validated['province'] ?? ($user->partner->province ?: '-'),
                    'city' => $validated['city'],
                    'district' => $validated['district'] ?? null,
                    'full_address' => $validated['full_address'],
                    'latitude' => $validated['latitude'],
                    'longitude' => $validated['longitude'],
                    'accuracy_meters' => $validated['gps_accuracy_meters'] ?? null,
                ]);
            }
        }

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
