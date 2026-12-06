<?php

namespace Tests\Feature;

use App\Models\AtlasTask;
use App\Models\AtlasWorker;
use App\Models\Partner;
use App\Models\User;
use App\Services\Robotics1618RejectionSummarySync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RejectionDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_rejection_details(): void
    {
        $this->get('/rejections')->assertRedirect('/login');
    }

    public function test_admin_sees_all_rejections_and_can_filter_by_reason(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        $userA = User::factory()->create(['role' => 'worker', 'email' => 'alpha@example.com']);
        $userB = User::factory()->create(['role' => 'worker', 'email' => 'beta@example.com']);

        $awA = AtlasWorker::create(['user_id' => $userA->id, 'atlas_email' => 'alpha@example.com']);
        $awB = AtlasWorker::create(['user_id' => $userB->id, 'atlas_email' => 'beta@example.com']);

        AtlasTask::create([
            'atlas_worker_id' => $awA->id,
            'atlas_task_id' => str_repeat('a', 24),
            'task_date' => now('Asia/Makassar')->toDateString(),
            'task_name' => 'Task Alpha',
            'worked_minutes' => 60,
            'approved_minutes' => 30,
            'rejected_minutes' => 30,
            'source_details' => ['rejection_reasons' => 'Wrong Task'],
        ]);

        AtlasTask::create([
            'atlas_worker_id' => $awB->id,
            'atlas_task_id' => str_repeat('b', 24),
            'task_date' => now('Asia/Makassar')->toDateString(),
            'task_name' => 'Task Beta',
            'worked_minutes' => 120,
            'approved_minutes' => 60,
            'rejected_minutes' => 60,
            'source_details' => ['rejection_reasons' => 'Duplicate Fraud'],
        ]);

        $this->actingAs($admin)
            ->get('/rejections')
            ->assertOk()
            ->assertSee('Semua Akun')
            ->assertSee('1j 30m')
            ->assertSee('alpha@example.com')
            ->assertSee('beta@example.com')
            ->assertSee('Duplicate Fraud')
            ->assertSee('Wrong Task');

        $this->actingAs($admin)
            ->get('/rejections?reason=Wrong+Task&tab=tasks')
            ->assertOk()
            ->assertSee('Task Alpha')
            ->assertDontSee('Task Beta');
    }

    public function test_mitra_only_sees_own_and_team_worker_rejections(): void
    {
        $mitraUser = User::factory()->create(['role' => 'mitra', 'email' => 'mitra@example.com']);
        $teamUser = User::factory()->create(['role' => 'worker', 'email' => 'team1@example.com']);
        $outsiderUser = User::factory()->create(['role' => 'worker', 'email' => 'outsider@example.com']);

        $mitra = Partner::create([
            'user_id' => $mitraUser->id,
            'partner_role' => Partner::ROLE_MAIN_ACCOUNT,
            'mitra_id' => 'KMK-M100',
            'full_name' => 'Main Account',
            'whatsapp_number' => '628111111111',
            'email' => 'mitra@example.com',
            'status' => Partner::STATUS_ACTIVE,
        ]);

        Partner::create([
            'user_id' => $teamUser->id,
            'partner_role' => Partner::ROLE_WORKER,
            'mitra_parent_id' => $mitra->id,
            'mitra_id' => 'KMK-W101',
            'full_name' => 'Team Worker',
            'whatsapp_number' => '628222222222',
            'email' => 'team1@example.com',
            'status' => Partner::STATUS_ACTIVE,
        ]);

        Partner::create([
            'user_id' => $outsiderUser->id,
            'partner_role' => Partner::ROLE_WORKER,
            'mitra_id' => 'KMK-W999',
            'full_name' => 'Outsider Worker',
            'whatsapp_number' => '628333333333',
            'email' => 'outsider@example.com',
            'status' => Partner::STATUS_ACTIVE,
        ]);

        $awTeam = AtlasWorker::create(['user_id' => $teamUser->id, 'atlas_email' => 'team1@example.com']);
        $awOutsider = AtlasWorker::create(['user_id' => $outsiderUser->id, 'atlas_email' => 'outsider@example.com']);

        AtlasTask::create([
            'atlas_worker_id' => $awTeam->id,
            'atlas_task_id' => str_repeat('c', 24),
            'task_date' => now('Asia/Makassar')->toDateString(),
            'task_name' => 'Team Task',
            'worked_minutes' => 60,
            'approved_minutes' => 20,
            'rejected_minutes' => 40,
            'source_details' => ['rejection_reasons' => 'Wrong Task'],
        ]);

        AtlasTask::create([
            'atlas_worker_id' => $awOutsider->id,
            'atlas_task_id' => str_repeat('d', 24),
            'task_date' => now('Asia/Makassar')->toDateString(),
            'task_name' => 'Outsider Task',
            'worked_minutes' => 120,
            'approved_minutes' => 0,
            'rejected_minutes' => 120,
            'source_details' => ['rejection_reasons' => 'Duplicate Fraud'],
        ]);

        $this->actingAs($mitraUser)
            ->get('/rejections')
            ->assertOk()
            ->assertSee('Tim & Akun Saya')
            ->assertSee('team1@example.com')
            ->assertSee('Wrong Task')
            ->assertDontSee('outsider@example.com')
            ->assertDontSee('Duplicate Fraud');
    }

    public function test_solo_worker_only_sees_own_rejections(): void
    {
        $workerUser = User::factory()->create(['role' => 'worker', 'email' => 'solo@example.com']);
        $otherUser = User::factory()->create(['role' => 'worker', 'email' => 'other@example.com']);

        Partner::create([
            'user_id' => $workerUser->id,
            'partner_role' => Partner::ROLE_WORKER,
            'mitra_id' => 'KMK-S100',
            'full_name' => 'Solo Worker',
            'whatsapp_number' => '628444444444',
            'email' => 'solo@example.com',
            'status' => Partner::STATUS_ACTIVE,
        ]);

        $awSolo = AtlasWorker::create(['user_id' => $workerUser->id, 'atlas_email' => 'solo@example.com']);
        $awOther = AtlasWorker::create(['user_id' => $otherUser->id, 'atlas_email' => 'other@example.com']);

        AtlasTask::create([
            'atlas_worker_id' => $awSolo->id,
            'atlas_task_id' => str_repeat('e', 24),
            'task_date' => now('Asia/Makassar')->toDateString(),
            'task_name' => 'Solo Recording',
            'worked_minutes' => 50,
            'approved_minutes' => 25,
            'rejected_minutes' => 25,
            'source_details' => ['rejection_reasons' => 'PII'],
        ]);

        AtlasTask::create([
            'atlas_worker_id' => $awOther->id,
            'atlas_task_id' => str_repeat('f', 24),
            'task_date' => now('Asia/Makassar')->toDateString(),
            'task_name' => 'Secret Other Recording',
            'worked_minutes' => 100,
            'approved_minutes' => 0,
            'rejected_minutes' => 100,
            'source_details' => ['rejection_reasons' => 'Fake Task'],
        ]);

        $this->actingAs($workerUser)
            ->get('/rejections')
            ->assertOk()
            ->assertSee('Akun Pribadi')
            ->assertSee('Solo Recording')
            ->assertSee('PII')
            ->assertDontSee('Secret Other Recording')
            ->assertDontSee('other@example.com')
            ->assertDontSee('Fake Task');
    }

    public function test_rejection_reasons_fallback_to_notes_and_source_status_when_details_empty(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin']);
        $worker = AtlasWorker::create(['atlas_email' => 'fraud@example.com', 'group' => 'ASTRO', 'active' => true]);
        $today = now('Asia/Makassar')->toDateString();

        // 1. source_status has snake_case fraud reason while notes='ok' and rejection_reasons=null
        AtlasTask::create([
            'atlas_worker_id' => $worker->id,
            'atlas_task_id' => str_repeat('1', 24),
            'task_date' => $today,
            'task_name' => 'Box up decorations',
            'worked_minutes' => 20,
            'approved_minutes' => 0,
            'rejected_minutes' => 20,
            'source_status' => 'duplicate_fraud',
            'notes' => 'ok',
            'source_details' => ['rejection_reasons' => null],
        ]);

        // 2. notes has reconciliation reason while rejection_reasons=''
        AtlasTask::create([
            'atlas_worker_id' => $worker->id,
            'atlas_task_id' => str_repeat('2', 24),
            'task_date' => $today,
            'task_name' => 'Clean counter',
            'worked_minutes' => 15,
            'approved_minutes' => 0,
            'rejected_minutes' => 15,
            'source_status' => 'rejected',
            'notes' => 'Wrong Task',
            'source_details' => ['rejection_reasons' => ''],
        ]);

        // 3. Truly generic notes='ok' and source_status='accepted' (partially approved) -> Tidak Ada Keterangan
        AtlasTask::create([
            'atlas_worker_id' => $worker->id,
            'atlas_task_id' => str_repeat('3', 24),
            'task_date' => $today,
            'task_name' => 'Empty drawer',
            'worked_minutes' => 10,
            'approved_minutes' => 2,
            'rejected_minutes' => 8,
            'source_status' => 'accepted',
            'notes' => 'ok',
            'source_details' => [],
        ]);

        $this->actingAs($admin)
            ->get('/rejections?tab=tasks')
            ->assertOk()
            ->assertSee('Duplicate Fraud')
            ->assertSee('Wrong Task')
            ->assertSee('Tidak Ada Keterangan')
            ->assertSee('Status: duplicate_fraud')
            ->assertSee('Status: accepted');

        $this->actingAs($admin)
            ->get('/rejections?tab=tasks&reason=Duplicate%20Fraud')
            ->assertOk()
            ->assertSee('Box up decorations')
            ->assertDontSee('Clean counter')
            ->assertDontSee('Empty drawer');

        $this->actingAs($admin)
            ->get('/rejections?tab=tasks&reason=Tidak%20Ada%20Keterangan')
            ->assertOk()
            ->assertSee('Empty drawer')
            ->assertDontSee('Box up decorations')
            ->assertDontSee('Clean counter');
    }

    public function test_1618_worker_rejection_summaries_sync_and_display_autoqa_reasons(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin']);
        $today = now('Asia/Makassar');
        $periodStart = $today->day <= 15
            ? $today->copy()->startOfMonth()->toDateString()
            : $today->copy()->day(16)->toDateString();
        $periodEnd = $today->day <= 15
            ? $today->copy()->day(15)->toDateString()
            : $today->copy()->endOfMonth()->toDateString();

        $worker = AtlasWorker::create([
            'atlas_email' => 'aikubiru25@kamerakitaid.site',
            'group' => 'ASTRO',
            'active' => true,
        ]);

        AtlasTask::create([
            'atlas_worker_id' => $worker->id,
            'atlas_task_id' => str_repeat('9', 24),
            'task_date' => $today->toDateString(),
            'task_name' => 'Put away every toy into bins and shelves',
            'worked_minutes' => 60,
            'approved_minutes' => 0,
            'rejected_minutes' => 60,
            'source_status' => 'rejected',
            'notes' => 'ok',
            'ingest_source' => '1618',
            'source_details' => ['rejection_reasons' => null],
        ]);

        $synced = app(Robotics1618RejectionSummarySync::class)->syncFromMetadata([
            'cycles' => [
                'current' => [
                    'number' => 5,
                    'start' => $periodStart,
                    'end' => $periodEnd,
                ],
            ],
            'workers' => [
                [
                    'email' => 'aikubiru25@kamerakitaid.site',
                    'total' => 1.0,
                    'billable' => 0.0,
                    'pending' => 0.0,
                    'rejected' => 1.0,
                    'rejected_processing' => 0.0,
                    'rejected_autoqa' => 1.0,
                    'reasons' => [
                        'Duplicate Fraud' => 0.75,
                        'Wrong Task' => 0.25,
                    ],
                    'main_reason' => 'Duplicate Fraud',
                ],
            ],
        ]);

        $this->assertSame(1, $synced);

        $this->actingAs($admin)
            ->get('/rejections?tab=workers')
            ->assertOk()
            ->assertSee('Duplicate Fraud')
            ->assertSee('Wrong Task')
            ->assertDontSee('Tidak Ada Keterangan');

        $this->actingAs($admin)
            ->get('/rejections?tab=tasks&reason=Duplicate%20Fraud')
            ->assertOk()
            ->assertSee('Put away every toy into bins and shelves')
            ->assertSee('Duplicate Fraud')
            ->assertSee('(Akun 1618)');
    }

    public function test_1618_closed_cycles_email_keyed_workers_sync_correctly(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin']);

        $synced = app(Robotics1618RejectionSummarySync::class)->syncFromMetadata([
            'cycles' => [
                'closed' => [
                    [
                        'number' => 4,
                        'start' => '2026-11-16',
                        'end' => '2026-11-30',
                        'workers' => [
                            'mafzalidki08@kamerakitaid.site' => [
                                'total' => 48.202,
                                'billable' => 27.1926,
                                'rejected' => 21.0094,
                                'pending' => 0.0,
                                'deferred' => 0.0,
                                'recordings' => 97,
                                'reasons' => [
                                    'Duplicate Fraud' => 20.226,
                                    'Fake Task Bad Actor' => 0.0311,
                                    'NSFW' => 0.0311,
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $this->assertSame(1, $synced);

        $worker = AtlasWorker::where('atlas_email', 'mafzalidki08@kamerakitaid.site')->firstOrFail();
        AtlasTask::create([
            'atlas_worker_id' => $worker->id,
            'atlas_task_id' => str_repeat('8', 24),
            'task_date' => '2026-11-28',
            'task_name' => 'Fold laundry',
            'worked_minutes' => 120,
            'approved_minutes' => 0,
            'rejected_minutes' => 120,
            'source_status' => 'rejected',
            'notes' => 'ok',
            'ingest_source' => '1618',
            'source_details' => [],
        ]);

        $this->actingAs($admin)
            ->get('/rejections?period=custom&start_date=2026-11-16&end_date=2026-11-30')
            ->assertOk()
            ->assertSee('Duplicate Fraud')
            ->assertSee('Fake Task Bad Actor')
            ->assertSee('NSFW')
            ->assertDontSee('Tidak Ada Keterangan');
    }
}
