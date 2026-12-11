<?php

namespace Tests\Feature;

use App\Models\AtlasTask;
use App\Models\AtlasWorker;
use App\Models\Business;
use App\Models\Partner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessOwnerCommercialTest extends TestCase
{
    use RefreshDatabase;

    public function test_business_owner_can_register_complete_onboarding_and_access_dedicated_dashboard(): void
    {
        $this->post(route('register.business-owner.store'), [
            'name' => 'Owner Kopi Senja',
            'username' => 'owner_kopi',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('onboarding.start', absolute: false));

        $user = User::where('email', 'owner_kopi@kamerakitaid.site')->firstOrFail();
        $this->assertFalse($user->has_completed_onboarding);
        $this->assertTrue($user->partner->isBusinessOwner());

        // Onboarding page renders dedicated Business Owner form
        $this->actingAs($user)
            ->get(route('onboarding.start'))
            ->assertOk()
            ->assertSee('Detail Usaha');

        // Submit full Business Owner onboarding
        $this->actingAs($user)
            ->post(route('onboarding.business.save'), [
                'whatsapp_number' => '081234567890',
                'nik' => '1234567890123456',
                'business_name' => 'Kopi Senja Banjarmasin',
                'business_category' => 'cafe_restaurant',
                'legal_entity_type' => 'perorangan',
                'operating_hours' => '08:00 - 22:00',
                'allowed_activity_groups' => ['specialized_skills'],
                'province' => 'Kalimantan Selatan',
                'city' => 'Kota Banjarmasin',
                'district' => 'Banjarmasin Utara',
                'full_address' => 'Jl. Brigjen Hasan Basri No. 10',
                'latitude' => -3.2986,
                'longitude' => 114.5901,
                'bank_name' => 'BCA',
                'bank_account_number' => '1234567890',
                'bank_account_owner' => 'Owner Kopi Senja',
                'site_permission_accepted' => '1',
                'tos_accepted' => '1',
            ])->assertRedirect(route('dashboard'));

        $user->refresh();
        $partner = $user->partner->fresh();
        $this->assertTrue($user->has_completed_onboarding);
        $this->assertNotNull($partner->business_id);

        $business = Business::findOrFail($partner->business_id);
        $this->assertSame('Kopi Senja Banjarmasin', $business->business_name);
        $this->assertSame('approved', $business->verification_status);
        $this->assertNotNull($business->site_permission_signed_at);

        // Dedicated Business Owner dashboard renders
        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Kopi Senja Banjarmasin')
            ->assertSee('Site Permission Signed')
            ->assertSee('Rp 80rb/j');
    }

    public function test_business_owner_can_add_commercial_worker_and_track_70k_10k_rates(): void
    {
        $ownerUser = User::factory()->create(['role' => 'worker', 'has_completed_onboarding' => true]);
        $ownerPartner = Partner::factory()->create([
            'user_id' => $ownerUser->id,
            'partner_role' => Partner::ROLE_BUSINESS_OWNER,
            'project_track' => Partner::TRACK_COMMERCIAL,
            'bank_name' => 'BCA',
            'bank_account_number' => '88888888',
            'bank_account_owner' => 'Owner Kopi',
        ]);
        $business = Business::create([
            'code' => 'BIZ-0001',
            'owner_partner_id' => $ownerPartner->id,
            'business_name' => 'Bengkel Maju Jaya',
            'business_category' => 'workshop_repair',
            'legal_entity_type' => 'perorangan',
            'province' => 'DKI Jakarta',
            'city' => 'Jakarta Selatan',
            'full_address' => 'Jl. Fatmawati No. 5',
            'allowed_activity_groups' => ['repairs_diy'],
            'verification_status' => 'approved',
            'site_permission_signed_at' => now(),
        ]);
        $ownerPartner->update(['business_id' => $business->id]);

        // Add Commercial Worker
        $this->actingAs($ownerUser)
            ->post(route('business.workers.store'), [
                'full_name' => 'Andi Teknisi',
                'username' => 'andi_teknisi',
                'whatsapp_number' => '081299998888',
                'narration_language' => 'id',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])->assertRedirect();

        $workerUser = User::where('email', 'andi_teknisi@kamerakitaid.site')->firstOrFail();
        $workerPartner = $workerUser->partner;
        $this->assertTrue($workerPartner->isCommercial());
        $this->assertSame($business->id, $workerPartner->business_id);
        $this->assertSame(70000, (int) $workerPartner->base_hourly_rate);

        // Record 10 approved hours (600 minutes) in AtlasTask
        $atlasWorker = AtlasWorker::create([
            'user_id' => $workerUser->id,
            'atlas_email' => $workerUser->email,
            'active' => true,
        ]);
        AtlasTask::create([
            'atlas_worker_id' => $atlasWorker->id,
            'atlas_task_id' => 'atlas-biz-1',
            'task_date' => now()->toDateString(),
            'task_name' => 'Servis Motor',
            'worked_minutes' => 600,
            'approved_minutes' => 600,
            'status' => 'approved',
        ]);

        // Commercial Worker sees dedicated Commercial Dashboard (Rp 70.000/jam, Bengkel Maju Jaya)
        $this->actingAs($workerUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Kontributor Komersil')
            ->assertSee('Bengkel Maju Jaya')
            ->assertSee('Rp 70.000')
            ->assertSee('Rp 700.000');

        // Business Owner sees Worker Rp 700.000, Owner Commission Rp 100.000, Total Package Rp 800.000
        $this->actingAs($ownerUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Rp 100.000')
            ->assertSee('Rp 800.000');
    }

    public function test_mitra_can_manage_commercial_businesses_and_see_10k_mitra_commission(): void
    {
        $mitraUser = User::factory()->create(['role' => 'worker', 'has_completed_onboarding' => true]);
        $mitraPartner = Partner::factory()->create([
            'user_id' => $mitraUser->id,
            'partner_role' => Partner::ROLE_MITRA,
        ]);

        $this->actingAs($mitraUser)
            ->post(route('vendor.businesses.store'), [
                'owner_name' => 'Siti Konveksi',
                'username' => 'siti_konveksi',
                'whatsapp_number' => '081377776666',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'business_name' => 'Konveksi Berkah',
                'business_category' => 'tailor_craft',
                'province' => 'Jawa Barat',
                'city' => 'Kota Bandung',
                'full_address' => 'Jl. Cihampelas No. 20',
                'allowed_activity_groups' => ['textile_craft'],
            ])->assertRedirect();

        $business = Business::where('business_name', 'Konveksi Berkah')->firstOrFail();
        $this->assertSame($mitraPartner->id, $business->mitra_partner_id);

        // Create a commercial worker with 10 approved hours under Konveksi Berkah
        $workerUser = User::factory()->create(['role' => 'worker', 'has_completed_onboarding' => true]);
        Partner::factory()->create([
            'user_id' => $workerUser->id,
            'mitra_id' => Partner::nextMitraId(),
            'partner_role' => Partner::ROLE_WORKER,
            'project_track' => Partner::TRACK_COMMERCIAL,
            'business_id' => $business->id,
            'mitra_parent_id' => $business->owner_partner_id,
            'base_hourly_rate' => 70000,
        ]);
        $atlasWorker = AtlasWorker::create([
            'user_id' => $workerUser->id,
            'atlas_email' => $workerUser->email,
            'active' => true,
        ]);
        AtlasTask::create([
            'atlas_worker_id' => $atlasWorker->id,
            'atlas_task_id' => 'atlas-mitra-biz-1',
            'task_date' => now()->toDateString(),
            'task_name' => 'Menjahit Kemeja',
            'worked_minutes' => 600,
            'approved_minutes' => 600,
            'status' => 'approved',
        ]);

        $this->actingAs($mitraUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Bisnis &amp; Kontributor Komersil Binaan Anda', false);

        $this->actingAs($mitraUser)
            ->get(route('vendor.businesses.index'))
            ->assertOk()
            ->assertSee('Konveksi Berkah')
            ->assertSee('Rp 90.000/jam')
            ->assertSee('Rp 100.000');
    }

    public function test_standard_register_with_commercial_activation_code_assigns_business_owner_role(): void
    {
        \App\Models\ActivationCode::create([
            'code' => 'KMK-08ALTW',
            'group_name' => 'COMMERCIAL-OWNER',
            'target_role' => Partner::ROLE_BUSINESS_OWNER,
            'project_track' => Partner::TRACK_COMMERCIAL,
        ]);

        $mitra = Partner::factory()->create([
            'user_id' => User::factory()->create(['role' => 'worker'])->id,
            'mitra_id' => Partner::nextMitraId(),
            'partner_role' => Partner::ROLE_MITRA,
            'bypass_worker_bank_onboarding' => true,
        ]);

        $this->post(route('register'), [
            'name' => 'Cafe Nusantara',
            'username' => 'Cafe_Nusantara',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'activation_code' => 'kmk-08altw',
            'referral_code' => $mitra->referral_code,
        ])->assertRedirect(route('onboarding.start', absolute: false))
          ->assertSessionHas('success');

        $user = User::where('email', 'cafe_nusantara@kamerakitaid.site')->firstOrFail();
        $this->assertFalse($user->has_completed_onboarding);
        $this->assertTrue($user->partner->isBusinessOwner());
        $this->assertTrue($user->partner->isCommercial());
        $this->assertSame($mitra->id, $user->partner->mitra_parent_id);

        $this->actingAs($user)
            ->get(route('onboarding.start'))
            ->assertOk()
            ->assertSee('Detail Usaha')
            ->assertSee('Pendaftaran akun berhasil!');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('onboarding.start'));
    }

    public function test_business_owner_and_mitra_mailbox_can_view_underling_otp_emails(): void
    {
        $mitraUser = User::factory()->create(['role' => 'worker', 'has_completed_onboarding' => true]);
        $mitraPartner = Partner::factory()->create([
            'user_id' => $mitraUser->id,
            'mitra_id' => Partner::nextMitraId(),
            'partner_role' => Partner::ROLE_MITRA,
        ]);

        $ownerUser = User::factory()->create(['role' => 'worker', 'has_completed_onboarding' => true]);
        $ownerPartner = Partner::factory()->create([
            'user_id' => $ownerUser->id,
            'mitra_id' => Partner::nextMitraId(),
            'partner_role' => Partner::ROLE_BUSINESS_OWNER,
            'project_track' => Partner::TRACK_COMMERCIAL,
            'mitra_parent_id' => $mitraPartner->id,
        ]);

        $business = Business::create([
            'code' => Business::nextCode(),
            'owner_partner_id' => $ownerPartner->id,
            'mitra_partner_id' => $mitraPartner->id,
            'business_name' => 'Kopi OTP',
            'business_category' => 'cafe_restaurant',
            'legal_entity_type' => 'perorangan',
            'verification_status' => 'approved',
        ]);
        $ownerPartner->update(['business_id' => $business->id]);

        $workerUser = User::factory()->create(['role' => 'worker', 'has_completed_onboarding' => true]);
        Partner::factory()->create([
            'user_id' => $workerUser->id,
            'mitra_id' => Partner::nextMitraId(),
            'partner_role' => Partner::ROLE_WORKER,
            'project_track' => Partner::TRACK_COMMERCIAL,
            'business_id' => $business->id,
            'mitra_parent_id' => $ownerPartner->id,
        ]);

        $outsiderUser = User::factory()->create(['role' => 'worker', 'has_completed_onboarding' => true]);
        Partner::factory()->create([
            'user_id' => $outsiderUser->id,
            'mitra_id' => Partner::nextMitraId(),
            'partner_role' => Partner::ROLE_BUSINESS_OWNER,
            'project_track' => Partner::TRACK_COMMERCIAL,
        ]);

        $otpEmail = \App\Models\CapturedEmail::create([
            'user_id' => $workerUser->id,
            'sender_address' => 'no-reply@atlas.example',
            'subject' => 'Kode OTP Atlas: 847291',
            'message_content' => '<p>OTP Anda: <b>847291</b></p>',
            'received_at' => now(),
        ]);

        // Business Owner can list and read Commercial Worker's OTP email
        $this->actingAs($ownerUser)
            ->getJson(route('mailbox.api.emails'))
            ->assertOk()
            ->assertSee('Kode OTP Atlas: 847291');

        $this->actingAs($ownerUser)
            ->getJson(route('mailbox.api.email.show', $otpEmail))
            ->assertOk()
            ->assertSee('847291');

        // Mitra can also list and read Commercial Worker's OTP email
        $this->actingAs($mitraUser)
            ->getJson(route('mailbox.api.emails'))
            ->assertOk()
            ->assertSee('Kode OTP Atlas: 847291');

        $this->actingAs($mitraUser)
            ->getJson(route('mailbox.api.email.show', $otpEmail))
            ->assertOk()
            ->assertSee('847291');

        // Unrelated Business Owner cannot see or read it
        $this->actingAs($outsiderUser)
            ->getJson(route('mailbox.api.emails'))
            ->assertOk()
            ->assertDontSee('Kode OTP Atlas: 847291');

        $this->actingAs($outsiderUser)
            ->getJson(route('mailbox.api.email.show', $otpEmail))
            ->assertForbidden();
    }
}
