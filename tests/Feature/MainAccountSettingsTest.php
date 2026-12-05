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

        $this->put(route('admin.settings.update'), ['main_account_enabled' => '0'])
            ->assertForbidden();
        $this->assertDatabaseHas('application_settings', ['key' => 'main_account', 'enabled' => true]);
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
}
