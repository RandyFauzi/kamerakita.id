<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminBoard;
use App\Models\AdminTask;
use App\Models\AdminTaskActivity;
use App\Models\AdminTaskChecklist;
use App\Models\AdminTaskComment;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TaskBoardController extends Controller
{
    public function index(): View
    {
        return view('admin.boards.index', [
            'initialSnapshot' => $this->buildSnapshot(),
        ]);
    }

    public function snapshot(): JsonResponse
    {
        return response()->json($this->buildSnapshot());
    }

    public function storeBoard(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['nullable', 'integer', 'exists:admin_boards,id'],
            'name' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'color' => ['nullable', 'string', Rule::in(['blue', 'indigo', 'emerald', 'amber', 'rose', 'slate'])],
        ]);

        $user = $request->user();
        $isUpdate = ! empty($validated['id']);

        $board = $isUpdate
            ? AdminBoard::findOrFail($validated['id'])
            : new AdminBoard(['created_by' => $user->id]);

        $board->fill([
            'name' => trim($validated['name']),
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
            'color' => $validated['color'] ?? ($board->color ?: 'blue'),
        ]);
        $board->save();

        $this->logActivity(
            $board->id,
            null,
            $user->id,
            $isUpdate ? 'board_updated' : 'board_created',
            $isUpdate
                ? "Memperbarui pengaturan board \"{$board->name}\"."
                : "Membuat board baru \"{$board->name}\"."
        );

        return response()->json([
            'board' => $this->serializeBoard($board),
            'snapshot' => $this->buildSnapshot(),
        ]);
    }

    public function destroyBoard(AdminBoard $board): JsonResponse
    {
        $board->delete();

        return response()->json([
            'deleted' => true,
            'snapshot' => $this->buildSnapshot(),
        ]);
    }

    public function storeTask(Request $request, AdminBoard $board): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['nullable', 'integer', 'exists:admin_tasks,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:15000'],
            'status' => ['required', 'string', Rule::in(array_keys(AdminTask::STATUSES))],
            'priority' => ['required', 'string', Rule::in(array_keys(AdminTask::PRIORITIES))],
            'start_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'pic_id' => ['nullable', 'integer', 'exists:users,id'],
            'labels' => ['nullable', 'array', 'max:10'],
            'labels.*' => ['string', 'max:40'],
            'checklists' => ['nullable', 'array', 'max:50'],
            'checklists.*.id' => ['nullable', 'integer'],
            'checklists.*.title' => ['required', 'string', 'max:255'],
            'checklists.*.is_done' => ['boolean'],
            'checklists.*.pic_id' => ['nullable', 'integer', 'exists:users,id'],
            'checklists.*.due_date' => ['nullable', 'date'],
        ]);

        $user = $request->user();
        $isUpdate = ! empty($validated['id']);

        $task = DB::transaction(function () use ($validated, $board, $user, $isUpdate) {
            if ($isUpdate) {
                $task = AdminTask::where('board_id', $board->id)->findOrFail($validated['id']);
                $oldStatus = $task->status;
                $oldPicId = $task->pic_id;
            } else {
                $maxPos = AdminTask::where('board_id', $board->id)
                    ->where('status', $validated['status'])
                    ->max('position') ?? -1;

                $task = new AdminTask([
                    'board_id' => $board->id,
                    'created_by' => $user->id,
                    'position' => $maxPos + 1,
                ]);
                $oldStatus = null;
                $oldPicId = null;
            }

            $labels = collect($validated['labels'] ?? [])
                ->map(fn ($label) => trim((string) $label))
                ->filter()
                ->unique()
                ->values()
                ->all();

            $task->fill([
                'title' => trim($validated['title']),
                'description' => $validated['description'] ?? null,
                'status' => $validated['status'],
                'priority' => $validated['priority'],
                'start_date' => $validated['start_date'] ?? null,
                'due_date' => $validated['due_date'] ?? null,
                'pic_id' => $validated['pic_id'] ?? null,
                'labels' => $labels,
            ]);
            $task->save();

            // Sync checklists (preserving IDs when present, supporting per-item PIC & due_date)
            $incomingItems = collect($validated['checklists'] ?? []);
            $keepIds = [];

            foreach ($incomingItems->values() as $idx => $item) {
                $title = trim((string) ($item['title'] ?? ''));
                if ($title === '') {
                    continue;
                }

                $checklist = ! empty($item['id'])
                    ? AdminTaskChecklist::where('task_id', $task->id)->find($item['id'])
                    : null;

                if (! $checklist) {
                    $checklist = new AdminTaskChecklist(['task_id' => $task->id]);
                }

                $checklist->fill([
                    'title' => $title,
                    'is_done' => (bool) ($item['is_done'] ?? false),
                    'pic_id' => $item['pic_id'] ?? null,
                    'due_date' => $item['due_date'] ?? null,
                    'position' => $idx,
                ]);
                $checklist->save();
                $keepIds[] = $checklist->id;
            }

            AdminTaskChecklist::where('task_id', $task->id)
                ->when(count($keepIds) > 0, fn ($q) => $q->whereNotIn('id', $keepIds))
                ->delete();

            if (! $isUpdate) {
                $this->logActivity(
                    $board->id,
                    $task->id,
                    $user->id,
                    'task_created',
                    "Menambahkan kartu \"{$task->title}\" di kolom " . AdminTask::STATUSES[$task->status] . '.'
                );
            } else {
                $changes = [];
                if ($oldStatus !== $task->status) {
                    $changes[] = 'status ke ' . AdminTask::STATUSES[$task->status];
                }
                if ($oldPicId !== $task->pic_id) {
                    $picName = $task->pic_id ? User::find($task->pic_id)?->name : 'Belum ditentukan';
                    $changes[] = "PIC utama menjadi {$picName}";
                }
                $summary = count($changes) > 0
                    ? 'Memperbarui kartu "' . $task->title . '" (' . implode(', ', $changes) . ').'
                    : 'Memperbarui detail kartu "' . $task->title . '".';

                $this->logActivity($board->id, $task->id, $user->id, 'task_updated', $summary);
            }

            return $task;
        });

        return response()->json([
            'taskId' => $task->id,
            'snapshot' => $this->buildSnapshot(),
        ]);
    }

    public function moveTask(Request $request, AdminTask $task): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(array_keys(AdminTask::STATUSES))],
            'position' => ['nullable', 'integer', 'min:0'],
        ]);

        $user = $request->user();
        $oldStatus = $task->status;
        $newStatus = $validated['status'];

        DB::transaction(function () use ($task, $validated, $newStatus, $oldStatus, $user) {
            $targetPosition = $validated['position'] ?? null;

            $siblings = AdminTask::where('board_id', $task->board_id)
                ->where('status', $newStatus)
                ->where('id', '!=', $task->id)
                ->orderBy('position')
                ->orderBy('id')
                ->get()
                ->values();

            $insertAt = $targetPosition === null
                ? $siblings->count()
                : max(0, min($targetPosition, $siblings->count()));

            $siblings->splice($insertAt, 0, [$task]);

            foreach ($siblings->values() as $idx => $item) {
                $item->status = $newStatus;
                $item->position = $idx;
                $item->save();
            }

            if ($oldStatus !== $newStatus) {
                $this->logActivity(
                    $task->board_id,
                    $task->id,
                    $user->id,
                    'task_moved',
                    'Memindahkan "' . $task->title . '" dari '
                        . (AdminTask::STATUSES[$oldStatus] ?? $oldStatus)
                        . ' ke '
                        . (AdminTask::STATUSES[$newStatus] ?? $newStatus)
                        . '.'
                );
            }
        });

        return response()->json([
            'snapshot' => $this->buildSnapshot(),
        ]);
    }

    public function updateDescription(Request $request, AdminTask $task): JsonResponse
    {
        $validated = $request->validate([
            'description' => ['nullable', 'string', 'max:15000'],
        ]);

        $task->description = $validated['description'] ?? null;
        $task->save();

        $this->logActivity(
            $task->board_id,
            $task->id,
            $request->user()->id,
            'description_updated',
            "Memperbarui deskripsi kartu \"{$task->title}\"."
        );

        return response()->json([
            'snapshot' => $this->buildSnapshot(),
        ]);
    }

    public function toggleChecklist(Request $request, AdminTaskChecklist $checklist): JsonResponse
    {
        $checklist->is_done = ! $checklist->is_done;
        $checklist->save();

        $task = $checklist->task;
        $statusLabel = $checklist->is_done ? 'menandai selesai' : 'membuka kembali';
        $this->logActivity(
            $task->board_id,
            $task->id,
            $request->user()->id,
            'checklist_toggled',
            ucfirst($statusLabel) . " todo \"{$checklist->title}\" pada kartu \"{$task->title}\"."
        );

        return response()->json([
            'snapshot' => $this->buildSnapshot(),
        ]);
    }

    public function destroyTask(Request $request, AdminTask $task): JsonResponse
    {
        $boardId = $task->board_id;
        $title = $task->title;
        $task->delete();

        $this->logActivity(
            $boardId,
            null,
            $request->user()->id,
            'task_deleted',
            "Menghapus kartu \"{$title}\"."
        );

        return response()->json([
            'deleted' => true,
            'snapshot' => $this->buildSnapshot(),
        ]);
    }

    public function storeComment(Request $request, AdminTask $task): JsonResponse
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $body = trim($validated['body']);

        AdminTaskComment::create([
            'task_id' => $task->id,
            'user_id' => $request->user()->id,
            'body' => $body,
        ]);

        $this->logActivity(
            $task->board_id,
            $task->id,
            $request->user()->id,
            'comment_added',
            "Menambahkan catatan pada \"{$task->title}\": {$body}"
        );

        return response()->json([
            'snapshot' => $this->buildSnapshot(),
        ]);
    }

    public function report(AdminBoard $board): JsonResponse
    {
        $board->load(['tasks.pic', 'tasks.checklists.pic']);
        $lines = [
            "*LAPORAN BOARD: {$board->name}*",
            'Diperbarui: ' . now('Asia/Makassar')->format('d M Y, H:i') . ' WITA',
            '',
        ];

        $total = $board->tasks->count();
        $done = $board->tasks->where('status', 'done')->count();
        $lines[] = "Ringkasan: {$done}/{$total} kartu selesai";
        $lines[] = '';

        foreach (AdminTask::STATUSES as $statusKey => $statusLabel) {
            $group = $board->tasks->where('status', $statusKey);
            if ($group->isEmpty()) {
                continue;
            }

            $lines[] = "*{$statusLabel} ({$group->count()})*";
            foreach ($group as $task) {
                $pic = $task->pic?->name ?? 'Tanpa PIC';
                $due = $task->due_date ? ' · Tenggat ' . $task->due_date->format('d M') : '';
                $checkTotal = $task->checklists->count();
                $checkDone = $task->checklists->where('is_done', true)->count();
                $checkInfo = $checkTotal > 0 ? " [{$checkDone}/{$checkTotal} todo]" : '';
                $lines[] = "- {$task->title} (PIC: {$pic}{$due}){$checkInfo}";

                foreach ($task->checklists as $item) {
                    $mark = $item->is_done ? '[x]' : '[ ]';
                    $itemPic = $item->pic ? " (@{$item->pic->name})" : '';
                    $lines[] = "  {$mark} {$item->title}{$itemPic}";
                }
            }
            $lines[] = '';
        }

        return response()->json([
            'report' => implode("\n", $lines),
        ]);
    }

    private function buildSnapshot(): array
    {
        $boards = AdminBoard::orderBy('id')->get();

        $tasks = AdminTask::with([
            'pic:id,name,role',
            'checklists.pic:id,name,role',
            'comments.user:id,name,role',
        ])->orderBy('position')->orderBy('id')->get();

        $activities = AdminTaskActivity::with('user:id,name,role')
            ->latest('created_at')
            ->latest('id')
            ->limit(300)
            ->get();

        $teamMembers = User::whereIn('role', [
            User::ROLE_SUPERADMIN,
            User::ROLE_ADMIN,
            User::ROLE_FINANCE,
            User::ROLE_ACCOUNTANT_TAX,
        ])
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'role'])
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'role' => $u->role,
                'initials' => $this->makeInitials($u->name),
            ])
            ->values();

        return [
            'boards' => $boards->map(fn (AdminBoard $b) => $this->serializeBoard($b))->values(),
            'tasks' => $tasks->map(fn (AdminTask $t) => $this->serializeTask($t))->values(),
            'activities' => $activities->map(fn (AdminTaskActivity $a) => [
                'id' => $a->id,
                'boardId' => $a->board_id,
                'taskId' => $a->task_id,
                'actor' => $a->user?->name ?? 'Sistem',
                'actorInitials' => $this->makeInitials($a->user?->name ?? 'S'),
                'action' => $a->action,
                'message' => $a->message,
                'createdAt' => $a->created_at?->toIso8601String(),
            ])->values(),
            'teamMembers' => $teamMembers,
            'statuses' => AdminTask::STATUSES,
            'priorities' => AdminTask::PRIORITIES,
        ];
    }

    private function serializeBoard(AdminBoard $board): array
    {
        return [
            'id' => $board->id,
            'name' => $board->name,
            'description' => $board->description ?? '',
            'color' => $board->color ?? 'blue',
            'createdAt' => $board->created_at?->toIso8601String(),
            'updatedAt' => $board->updated_at?->toIso8601String(),
        ];
    }

    private function serializeTask(AdminTask $task): array
    {
        return [
            'id' => $task->id,
            'boardId' => $task->board_id,
            'title' => $task->title,
            'description' => $task->description ?? '',
            'status' => $task->status,
            'priority' => $task->priority,
            'position' => $task->position,
            'startDate' => $task->start_date?->format('Y-m-d'),
            'dueDate' => $task->due_date?->format('Y-m-d'),
            'labels' => $task->labels ?? [],
            'picId' => $task->pic_id,
            'picName' => $task->pic?->name,
            'picInitials' => $task->pic ? $this->makeInitials($task->pic->name) : null,
            'checklists' => $task->checklists->map(fn (AdminTaskChecklist $c) => [
                'id' => $c->id,
                'title' => $c->title,
                'isDone' => (bool) $c->is_done,
                'picId' => $c->pic_id,
                'picName' => $c->pic?->name,
                'picInitials' => $c->pic ? $this->makeInitials($c->pic->name) : null,
                'dueDate' => $c->due_date?->format('Y-m-d'),
            ])->values(),
            'comments' => $task->comments->map(fn (AdminTaskComment $cm) => [
                'id' => $cm->id,
                'userName' => $cm->user?->name ?? 'Admin',
                'userInitials' => $this->makeInitials($cm->user?->name ?? 'A'),
                'body' => $cm->body,
                'createdAt' => $cm->created_at?->toIso8601String(),
            ])->values(),
            'createdAt' => $task->created_at?->toIso8601String(),
            'updatedAt' => $task->updated_at?->toIso8601String(),
        ];
    }

    private function logActivity(int $boardId, ?int $taskId, ?int $userId, string $action, string $message): void
    {
        AdminTaskActivity::create([
            'board_id' => $boardId,
            'task_id' => $taskId,
            'user_id' => $userId,
            'action' => $action,
            'message' => $message,
            'created_at' => now(),
        ]);
    }

    private function makeInitials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        if (count($parts) >= 2) {
            return strtoupper(substr($parts[0], 0, 1) . substr($parts[1], 0, 1));
        }

        return strtoupper(substr($name, 0, 2));
    }
}
