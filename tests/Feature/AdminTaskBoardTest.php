<?php

namespace Tests\Feature;

use App\Models\AdminBoard;
use App\Models\AdminTask;
use App\Models\AdminTaskChecklist;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTaskBoardTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_admin_task_boards(): void
    {
        $worker = User::factory()->create([
            'role' => 'worker',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($worker)
            ->get(route('admin.boards.index'))
            ->assertForbidden();
    }

    public function test_admin_can_create_board_and_task_with_per_todo_pic_and_timeline_dates(): void
    {
        $admin = User::factory()->create([
            'name' => 'Randy Admin',
            'role' => User::ROLE_SUPERADMIN,
            'email_verified_at' => now(),
        ]);

        $picTwo = User::factory()->create([
            'name' => 'Siti Operasional',
            'role' => User::ROLE_ADMIN,
            'email_verified_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.boards.index'))
            ->assertOk();

        $boardRes = $this->actingAs($admin)
            ->postJson(route('admin.boards.store'), [
                'name' => 'Operasional Mingguan',
                'description' => 'Koordinasi QC dan payroll',
                'color' => 'blue',
            ])
            ->assertOk();

        $boardId = $boardRes->json('board.id');
        $this->assertNotNull($boardId);

        $taskRes = $this->actingAs($admin)
            ->postJson(route('admin.boards.tasks.store', ['board' => $boardId]), [
                'title' => 'Rekonsiliasi Payroll Desember',
                'description' => 'Pastikan semua recording terverifikasi',
                'status' => 'ready',
                'priority' => 'high',
                'start_date' => '2026-12-08',
                'due_date' => '2026-12-12',
                'pic_id' => $admin->id,
                'labels' => ['Payroll', 'QC'],
                'checklists' => [
                    [
                        'title' => 'Cek data Atlas sync',
                        'is_done' => false,
                        'pic_id' => $admin->id,
                        'due_date' => '2026-12-09',
                    ],
                    [
                        'title' => 'Verifikasi rekening mitra baru',
                        'is_done' => true,
                        'pic_id' => $picTwo->id,
                        'due_date' => '2026-12-10',
                    ],
                ],
            ])
            ->assertOk();

        $taskId = $taskRes->json('taskId');
        $task = AdminTask::with('checklists')->findOrFail($taskId);

        $this->assertSame('ready', $task->status);
        $this->assertSame('2026-12-08', $task->start_date?->format('Y-m-d'));
        $this->assertSame('2026-12-12', $task->due_date?->format('Y-m-d'));
        $this->assertSame($admin->id, $task->pic_id);
        $this->assertCount(2, $task->checklists);
        $this->assertSame($picTwo->id, $task->checklists[1]->pic_id);
        $this->assertTrue($task->checklists[1]->is_done);
    }

    public function test_admin_can_move_task_toggle_checklist_comment_and_generate_report(): void
    {
        $admin = User::factory()->create([
            'name' => 'Randy Admin',
            'role' => User::ROLE_ADMIN,
            'email_verified_at' => now(),
        ]);

        $board = AdminBoard::create([
            'name' => 'Sprint Web',
            'created_by' => $admin->id,
        ]);

        $task = AdminTask::create([
            'board_id' => $board->id,
            'title' => 'Audit Invoice Klien',
            'status' => 'backlog',
            'priority' => 'normal',
            'position' => 0,
            'start_date' => '2026-12-08',
            'due_date' => '2026-12-10',
            'pic_id' => $admin->id,
            'created_by' => $admin->id,
        ]);

        $checklist = AdminTaskChecklist::create([
            'task_id' => $task->id,
            'title' => 'Kirim draft ke finance',
            'is_done' => false,
            'pic_id' => $admin->id,
            'position' => 0,
        ]);

        $this->actingAs($admin)
            ->patchJson(route('admin.boards.tasks.move', ['task' => $task->id]), [
                'status' => 'in_progress',
                'position' => 0,
            ])
            ->assertOk();

        $this->assertSame('in_progress', $task->fresh()->status);

        $this->actingAs($admin)
            ->patchJson(route('admin.boards.checklists.toggle', ['checklist' => $checklist->id]))
            ->assertOk();

        $this->assertTrue($checklist->fresh()->is_done);

        $this->actingAs($admin)
            ->postJson(route('admin.boards.tasks.comments.store', ['task' => $task->id]), [
                'body' => 'Sudah dikonfirmasi dengan tim finance.',
            ])
            ->assertOk();

        $reportRes = $this->actingAs($admin)
            ->getJson(route('admin.boards.report', ['board' => $board->id]))
            ->assertOk();

        $reportText = $reportRes->json('report');
        $this->assertStringContainsString('Audit Invoice Klien', $reportText);
        $this->assertStringContainsString('[x] Kirim draft ke finance (@Randy Admin)', $reportText);
    }
}
