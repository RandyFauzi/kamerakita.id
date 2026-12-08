<?php

namespace Tests\Feature;

use App\Models\CapturedEmail;
use App\Models\Partner;
use App\Models\PaymentCycle;
use App\Models\PaymentCycleEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MainAccountSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_full_admin_can_change_the_setting(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'worker']))
            ->get(route('admin.settings.index'))->assertForbidden();

        $this->put(route('admin.settings.update'), ['main_account_enabled' => '1'])
            ->assertForbidden();
        $this->assertDatabaseHas('application_settings', ['key' => 'main_account', 'enabled' => false]);
    }

    public function test_main_account_ui_is_hidden_when_disabled_and_migration_converts_accounts_to_workers(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'has_completed_onboarding' => true]);

        $this->actingAs($admin)
            ->get(route('partners.index'))
            ->assertOk()
            ->assertDontSee('Pengajuan Akun Induk')
            ->assertDontSee('Main Account (');

        $this->actingAs($admin)
            ->get(route('payments.manage'))
            ->assertOk()
            ->assertDontSee('Main Account');

        $mainUser = User::factory()->create(['role' => 'main_account', 'has_completed_onboarding' => true]);
        $mainPartner = Partner::factory()->create([
            'user_id' => $mainUser->id,
            'partner_role' => Partner::ROLE_MAIN_ACCOUNT,
            'bypass_worker_bank_onboarding' => true,
            'status' => Partner::STATUS_ACTIVE,
        ]);
        $subWorker = Partner::factory()->create([
            'mitra_parent_id' => $mainPartner->id,
            'partner_role' => Partner::ROLE_WORKER,
            'bypass_worker_bank_onboarding' => true,
            'status' => Partner::STATUS_ACTIVE,
        ]);

        $migration = require database_path('migrations/2026_12_06_190000_disable_main_account_and_convert_to_workers.php');
        $migration->up();

        $this->assertDatabaseHas('application_settings', ['key' => 'main_account', 'enabled' => false]);
        $this->assertDatabaseHas('partners', [
            'id' => $mainPartner->id,
            'partner_role' => Partner::ROLE_WORKER,
            'bypass_worker_bank_onboarding' => false,
        ]);
        $this->assertDatabaseHas('partners', [
            'id' => $subWorker->id,
            'mitra_parent_id' => null,
            'partner_role' => Partner::ROLE_WORKER,
            'bypass_worker_bank_onboarding' => false,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $mainUser->id,
            'role' => 'worker',
        ]);
    }

    public function test_turning_main_account_off_and_on_preserves_membership_and_scopes_mailbox_access(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create(['role' => 'main_account', 'has_completed_onboarding' => true]);
        $parent = Partner::factory()->create(['user_id' => $owner->id, 'partner_role' => Partner::ROLE_MAIN_ACCOUNT, 'status' => Partner::STATUS_ACTIVE]);
        $worker = Partner::factory()->create([
            'mitra_parent_id' => $parent->id,
            'partner_role' => Partner::ROLE_WORKER,
            'status' => Partner::STATUS_ACTIVE,
        ]);
        $mail = CapturedEmail::create([
            'user_id' => $worker->user_id,
            'sender_address' => 'otp@example.com',
            'subject' => 'OTP',
            'message_content' => 'Test',
            'received_at' => now(),
        ]);

        $this->actingAs($admin)->put(route('admin.settings.update'), ['main_account_enabled' => '0'])
            ->assertRedirect(route('admin.settings.index'));
        $this->assertSame(Partner::ROLE_WORKER, $parent->fresh()->effectiveRole());
        $this->assertNull($worker->fresh()->effectiveTeamParent());
        $this->assertDatabaseHas('partners', ['id' => $parent->id, 'partner_role' => Partner::ROLE_MAIN_ACCOUNT]);
        $this->assertDatabaseHas('partners', ['id' => $worker->id, 'mitra_parent_id' => $parent->id]);

        $this->actingAs($owner)->get(route('dashboard'))->assertOk()->assertViewIs('dashboard.worker');
        $this->get(route('main-account.request'))->assertNotFound();
        config(['features.leaderboard' => true]);
        $this->get(route('leaderboard.index'))->assertOk()->assertDontSee('Individu &amp; Main Account', false);
        $this->get(route('vendor.recordings.index'))->assertForbidden();
        $this->getJson('/mailbox/api/emails/'.$mail->id)->assertForbidden();
        $this->actingAs($worker->user)->getJson('/mailbox/api/emails/'.$mail->id)->assertOk();

        $this->actingAs($admin)->put(route('admin.settings.update'), ['main_account_enabled' => '1'])
            ->assertRedirect(route('admin.settings.index'));
        $this->assertTrue($parent->fresh()->isTeamParent());
        $this->assertTrue($worker->fresh()->effectiveTeamParent()->is($parent));
        $this->actingAs($owner)->getJson('/mailbox/api/emails/'.$mail->id)->assertOk();
    }

    public function test_unpaid_subaccount_is_held_while_the_feature_is_off(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $parent = Partner::factory()->create(['partner_role' => Partner::ROLE_MAIN_ACCOUNT]);
        $worker = Partner::factory()->create([
            'mitra_parent_id' => $parent->id,
            'partner_role' => Partner::ROLE_WORKER,
            'status' => Partner::STATUS_ACTIVE,
        ]);
        $cycle = PaymentCycle::create(['name' => 'Test cycle']);
        $entry = PaymentCycleEntry::create([
            'payment_cycle_id' => $cycle->id,
            'partner_id' => $worker->id,
            'worker_email' => $worker->user->email,
            'amount_to_pay_idr' => 60000,
        ]);

        $this->actingAs($admin)->put(route('admin.settings.update'), ['main_account_enabled' => '0']);
        $this->get(route('payments.export-csv', ['cycle_id' => $cycle->id, 'variant' => 'bank']))
            ->assertSessionHas('error');
        $this->post(route('payments.update-status'), ['entry_ids' => [$entry->id], 'status' => 'paid'])
            ->assertSessionHas('error');
        $this->assertFalse($entry->fresh()->is_paid);

        $this->put(route('admin.settings.update'), ['main_account_enabled' => '1']);
        $this->post(route('payments.update-status'), ['entry_ids' => [$entry->id], 'status' => 'paid'])
            ->assertSessionHas('success');
        $this->assertTrue($entry->fresh()->is_paid);
    }

    public function test_admin_can_view_main_account_archive_read_only_when_disabled(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'has_completed_onboarding' => true]);
        $workerUser = User::factory()->create(['role' => 'worker', 'has_completed_onboarding' => true]);
        $partner = Partner::factory()->create([
            'user_id' => $workerUser->id,
            'partner_role' => Partner::ROLE_WORKER,
            'status' => Partner::STATUS_ACTIVE,
        ]);

        $req = \App\Models\MainAccountRequest::create([
            'user_id' => $workerUser->id,
            'partner_id' => $partner->id,
            'email' => $workerUser->email,
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.main-account-requests.index'))
            ->assertOk()
            ->assertSee('Mode Arsip Khusus Admin (Read-Only)');

        $this->actingAs($admin)
            ->post(route('admin.main-account-requests.approve', $req))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('admin.main-account-requests.reject', $req))
            ->assertForbidden();

        $this->actingAs($workerUser)
            ->get(route('admin.main-account-requests.index'))
            ->assertForbidden();

        $this->actingAs($workerUser)
            ->get(route('main-account.request'))
            ->assertNotFound();
    }
}
