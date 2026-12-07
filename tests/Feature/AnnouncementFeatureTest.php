<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Partner;
use App\Models\User;
use App\Services\AnnouncementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AnnouncementFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_admin_announcements(): void
    {
        $worker = User::factory()->create([
            'role' => 'worker',
            'has_completed_onboarding' => true,
        ]);

        $this->actingAs($worker)
            ->get(route('admin.announcements.index'))
            ->assertForbidden();
    }

    public function test_admin_can_crud_announcement_with_optimized_image(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create([
            'role' => 'admin',
            'has_completed_onboarding' => true,
        ]);

        $image = UploadedFile::fake()->image('banner.png', 1800, 900);

        $response = $this->actingAs($admin)->post(route('admin.announcements.store'), [
            'title' => 'Pengumuman Libur Nasional',
            'badge_label' => 'INFO PENTING',
            'type' => 'warning',
            'body' => '<p>Jadwal pencairan <b>dimajukan</b>.<script>alert(1)</script></p>',
            'image' => $image,
            'cta_label' => 'Cek Jadwal',
            'cta_url' => '/payment-history',
            'target_roles' => ['worker', 'mitra'],
            'frequency' => 'daily',
            'priority' => 10,
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.announcements.index'));

        $announcement = Announcement::where('title', 'Pengumuman Libur Nasional')->firstOrFail();
        $this->assertSame('Pengumuman Libur Nasional', $announcement->title);
        $this->assertSame(['worker', 'mitra'], $announcement->target_roles);
        $this->assertSame('daily', $announcement->frequency);
        $this->assertNotNull($announcement->image_path);
        Storage::disk('local')->assertExists($announcement->image_path);
        $this->assertStringNotContainsString('<script>', $announcement->sanitizedBody());

        // Stream image endpoint
        $this->actingAs($admin)
            ->get(route('announcements.image', $announcement))
            ->assertOk();

        // Toggle inactive
        $this->actingAs($admin)
            ->post(route('admin.announcements.toggle', $announcement))
            ->assertRedirect();
        $this->assertFalse($announcement->fresh()->is_active);

        // Delete cleans up image
        $imagePath = $announcement->image_path;
        $this->actingAs($admin)
            ->delete(route('admin.announcements.destroy', $announcement))
            ->assertRedirect(route('admin.announcements.index'));

        $this->assertDatabaseMissing('announcements', ['id' => $announcement->id]);
        Storage::disk('local')->assertMissing($imagePath);
    }

    public function test_role_targeting_and_schedule_window_are_enforced(): void
    {
        Announcement::query()->update(['is_active' => false]);

        $workerUser = User::factory()->create(['role' => 'worker', 'has_completed_onboarding' => true]);
        Partner::factory()->create([
            'user_id' => $workerUser->id,
            'partner_role' => Partner::ROLE_WORKER,
            'nik' => '3201010101990001',
            'status' => Partner::STATUS_ACTIVE,
        ]);

        $mitraUser = User::factory()->create(['role' => 'worker', 'has_completed_onboarding' => true]);
        Partner::factory()->create([
            'user_id' => $mitraUser->id,
            'partner_role' => Partner::ROLE_MITRA,
            'nik' => '3201010101990002',
            'status' => Partner::STATUS_ACTIVE,
        ]);

        // Future scheduled announcement should not show
        Announcement::create([
            'title' => 'Belum Mulai',
            'type' => 'info',
            'body' => 'Belum mulai.',
            'target_roles' => ['all'],
            'frequency' => 'once',
            'is_active' => true,
            'starts_at' => now()->addHour(),
        ]);

        // Worker-only active announcement
        Announcement::create([
            'title' => 'Khusus Worker',
            'type' => 'info',
            'body' => 'Pesan untuk worker.',
            'target_roles' => ['worker'],
            'frequency' => 'once',
            'is_active' => true,
        ]);

        $this->actingAs($workerUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Khusus Worker')
            ->assertDontSee('Belum Mulai');

        $this->actingAs($mitraUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Khusus Worker')
            ->assertDontSee('Belum Mulai');
    }

    public function test_frequency_rules_once_per_login_daily_and_always(): void
    {
        Announcement::query()->update(['is_active' => false]);

        $user = User::factory()->create(['role' => 'worker', 'has_completed_onboarding' => true]);
        $service = app(AnnouncementService::class);

        // 1. ONCE
        $once = Announcement::create([
            'title' => 'Once Popup',
            'type' => 'info',
            'body' => 'Once',
            'target_roles' => ['all'],
            'frequency' => 'once',
            'is_active' => true,
        ]);

        $this->assertSame($once->id, $service->getActiveForUser($user, 'sess-1')?->id);
        $this->actingAs($user)->postJson(route('announcements.dismiss', $once))->assertOk();
        $this->assertNull($service->getActiveForUser($user, 'sess-2'));
        $once->update(['is_active' => false]);

        // 2. PER_LOGIN
        $perLogin = Announcement::create([
            'title' => 'Per Login Popup',
            'type' => 'info',
            'body' => 'Per Login',
            'target_roles' => ['all'],
            'frequency' => 'per_login',
            'is_active' => true,
        ]);

        $service->dismiss($perLogin, $user, 'sess-a');
        $this->assertNull($service->getActiveForUser($user, 'sess-a'));
        $this->assertSame($perLogin->id, $service->getActiveForUser($user, 'sess-b')?->id);
        $perLogin->update(['is_active' => false]);

        // 3. DAILY
        $daily = Announcement::create([
            'title' => 'Daily Popup',
            'type' => 'info',
            'body' => 'Daily',
            'target_roles' => ['all'],
            'frequency' => 'daily',
            'is_active' => true,
        ]);

        $service->dismiss($daily, $user, 'sess-a');
        $this->assertNull($service->getActiveForUser($user, 'sess-b'));
        $this->travel(25)->hours();
        $this->assertSame($daily->id, $service->getActiveForUser($user, 'sess-b')?->id);
        $daily->update(['is_active' => false]);

        // 4. ALWAYS
        $always = Announcement::create([
            'title' => 'Always Popup',
            'type' => 'urgent',
            'body' => 'Always',
            'target_roles' => ['all'],
            'frequency' => 'always',
            'is_active' => true,
        ]);

        $service->dismiss($always, $user, 'sess-a');
        $this->assertSame($always->id, $service->getActiveForUser($user, 'sess-a')?->id);
    }
}
