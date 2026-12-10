<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\AtlasTask;
use App\Models\Household;
use App\Models\Partner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HouseholdGpsMappingTest extends TestCase
{
    use RefreshDatabase;

    public function test_onboarding_requires_address_and_gps_and_clusters_within_15_meters(): void
    {
        $user1 = User::factory()->create(['role' => 'worker', 'has_completed_onboarding' => false]);
        Partner::factory()->create(['user_id' => $user1->id, 'partner_role' => Partner::ROLE_WORKER]);

        // Missing GPS fails validation
        $this->actingAs($user1)
            ->post(route('onboarding.save'), [
                'country_code' => 'ID',
                'whatsapp_number' => '081234567890',
                'payment_method' => 'bank_transfer',
                'bank_name' => 'BCA',
                'bank_account_number' => '1234567890',
                'bank_account_owner' => 'Budi',
                'province' => 'Jawa Barat',
                'city' => 'Kota Bandung',
                'full_address' => 'Jl. Dago No. 10',
                'tos_accepted' => '1',
            ])
            ->assertSessionHasErrors(['latitude', 'longitude']);

        // Valid submission creates Household HH-0001
        $this->actingAs($user1)
            ->post(route('onboarding.save'), [
                'country_code' => 'ID',
                'whatsapp_number' => '081234567890',
                'payment_method' => 'bank_transfer',
                'bank_name' => 'BCA',
                'bank_account_number' => '1234567890',
                'bank_account_owner' => 'Budi',
                'province' => 'Jawa Barat',
                'city' => 'Kota Bandung',
                'district' => 'Coblong',
                'full_address' => 'Jl. Dago No. 10',
                'latitude' => '-6.8914800',
                'longitude' => '107.6106500',
                'gps_accuracy_meters' => '10',
                'tos_accepted' => '1',
            ])
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseCount('households', 1);
        $hh = Household::firstOrFail();
        $this->assertSame('HH-0001', $hh->code);
        $this->assertSame(50.0, $hh->quota_hours);

        // Second user ~8m away shares the SAME Household
        $user2 = User::factory()->create(['role' => 'worker', 'has_completed_onboarding' => false]);
        Partner::factory()->create(['user_id' => $user2->id, 'partner_role' => Partner::ROLE_WORKER]);

        $this->actingAs($user2)
            ->post(route('onboarding.save'), [
                'country_code' => 'ID',
                'whatsapp_number' => '081234567891',
                'payment_method' => 'bank_transfer',
                'bank_name' => 'BRI',
                'bank_account_number' => '9876543210',
                'bank_account_owner' => 'Siti',
                'province' => 'Jawa Barat',
                'city' => 'Kota Bandung',
                'full_address' => 'Jl. Dago No. 10B',
                'latitude' => '-6.8915300', // ~5.5m south
                'longitude' => '107.6106800',
                'tos_accepted' => '1',
            ])
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseCount('households', 1);
        $this->assertSame($hh->id, $user2->partner->fresh()->household_id);
    }

    public function test_missing_address_gps_popup_directs_to_profile_and_profile_update_assigns_household(): void
    {
        // Deactivate higher priority NIK popup for this test by giving user a NIK
        $user = User::factory()->create(['role' => 'worker', 'has_completed_onboarding' => true]);
        $partner = Partner::factory()->create([
            'user_id' => $user->id,
            'partner_role' => Partner::ROLE_WORKER,
            'country_code' => 'ID',
            'nik' => '3201010101990001',
            'full_address' => null,
            'city' => null,
            'latitude' => null,
            'longitude' => null,
        ]);

        // Popup appears on dashboard linking to /profile?focus=address#address
        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Lengkapi Alamat Lengkap &amp; Lokasi GPS Anda', false)
            ->assertSee('/profile?focus=address#address', false);

        // User updates address + GPS on profile
        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'full_name' => $partner->full_name,
                'whatsapp_number' => $partner->whatsapp_number,
                'has_headstrap' => '1',
                'province' => 'DKI Jakarta',
                'city' => 'Jakarta Selatan',
                'district' => 'Tebet',
                'full_address' => 'Jl. Tebet Barat No. 5',
                'latitude' => '-6.2307000',
                'longitude' => '106.8495000',
            ])
            ->assertRedirect(route('profile.edit'));

        $this->assertNotNull($partner->fresh()->household_id);

        // Popup disappears once address + GPS are filled
        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Lengkapi Alamat Lengkap &amp; Lokasi GPS Anda', false);
    }

    public function test_admin_gps_dashboard_tracks_remaining_50h_quota_and_never_recorded_atlas(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'has_completed_onboarding' => true]);

        $hhActive = Household::create([
            'code' => 'HH-0001',
            'name' => 'Rumah Tebet, Jakarta Selatan',
            'province' => 'DKI Jakarta',
            'city' => 'Jakarta Selatan',
            'address' => 'Jl. Tebet No. 1',
            'latitude' => -6.2307,
            'longitude' => 106.8495,
            'quota_hours' => 50,
        ]);

        $hhEmpty = Household::create([
            'code' => 'HH-0002',
            'name' => 'Rumah Coblong, Kota Bandung',
            'province' => 'Jawa Barat',
            'city' => 'Kota Bandung',
            'address' => 'Jl. Dago No. 2',
            'latitude' => -6.8914,
            'longitude' => 107.6106,
            'quota_hours' => 50,
        ]);

        $p1 = Partner::factory()->create([
            'household_id' => $hhActive->id,
            'partner_role' => Partner::ROLE_WORKER,
            'province' => 'DKI Jakarta',
            'city' => 'Jakarta Selatan',
        ]);

        $p2 = Partner::factory()->create([
            'household_id' => $hhEmpty->id,
            'partner_role' => Partner::ROLE_WORKER,
            'province' => 'Jawa Barat',
            'city' => 'Kota Bandung',
        ]);

        // 15 hours (900 approved minutes) recorded on p1 -> 35 hours remaining
        $atlasWorker = \App\Models\AtlasWorker::create([
            'user_id' => $p1->user_id,
            'atlas_email' => $p1->user->email ?? 'worker1@example.com',
            'active' => true,
        ]);

        AtlasTask::create([
            'atlas_worker_id' => $atlasWorker->id,
            'atlas_task_id' => 'atlas-hh-1',
            'task_date' => now()->toDateString(),
            'task_name' => 'Sample Recording',
            'worked_minutes' => 900,
            'approved_minutes' => 900,
            'status' => 'approved',
        ]);

        // Default locale (id)
        $this->actingAs($admin)
            ->get(route('admin.households.index'))
            ->assertOk()
            ->assertSee('Peta Household &amp; Kuota GPS', false)
            ->assertSee('HH-0001')
            ->assertSee('15 / 50 jam')
            ->assertSee('Sisa 35j')
            ->assertSee('HH-0002')
            ->assertSee('Belum Pernah Atlas');

        // English locale via session
        $this->actingAs($admin)
            ->withSession(['locale' => 'en'])
            ->get(route('admin.households.index'))
            ->assertOk()
            ->assertSee('Household &amp; GPS Quota Map', false)
            ->assertSee('15 / 50 hrs')
            ->assertSee('35 h left')
            ->assertSee('Never Recorded Atlas');

        // Filter by never_recorded shows only HH-0002
        $this->actingAs($admin)
            ->get(route('admin.households.index', ['status' => 'never_recorded']))
            ->assertOk()
            ->assertSee('HH-0002')
            ->assertDontSee('HH-0001');
    }
}
