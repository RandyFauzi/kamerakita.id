<?php

namespace App\Http\Controllers;

use App\Models\AtlasTask;
use App\Models\AtlasWorker;
use App\Models\AtlasWorkerRejectionSummary;
use App\Models\Partner;
use App\Models\User;
use App\Services\CalculatePartnerMetricsService;
use App\Services\DashboardCacheService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RejectionDetailController extends Controller
{
    public function index(Request $request, CalculatePartnerMetricsService $metricsService)
    {
        $user = Auth::user();
        $isAdmin = $user->hasFullAdminAccess();
        $partner = Partner::where('user_id', $user->id)->first();
        $isTeamParent = ! $isAdmin && $partner && $partner->isTeamParent();

        // Determine allowed AtlasWorker IDs for non-admin users
        $allowedAtlasWorkerIds = null;
        if (! $isAdmin) {
            $allowedAtlasWorkerIds = $this->resolveScopedAtlasWorkerIds($user, $partner, $isTeamParent);
        }

        // Resolve period window
        [$periodKey, $startDate, $endDate, $periodLabel] = $this->resolvePeriodWindow($request, $metricsService);

        $search = trim((string) $request->input('search', ''));
        $selectedReason = trim((string) $request->input('reason', ''));
        $source = trim((string) $request->input('source', ''));
        $defaultTab = ($isAdmin || $isTeamParent) ? 'workers' : 'tasks';
        $activeTab = in_array($request->input('tab'), ['workers', 'tasks'], true)
            ? $request->input('tab')
            : $defaultTab;

        // Build base scoped query (period + ownership + optional search/source)
        $baseQuery = AtlasTask::query();

        if ($allowedAtlasWorkerIds !== null) {
            if ($allowedAtlasWorkerIds->isEmpty()) {
                $baseQuery->whereRaw('1 = 0');
            } else {
                $baseQuery->whereIn('atlas_worker_id', $allowedAtlasWorkerIds);
            }
        }

        if ($startDate && $endDate) {
            $baseQuery->whereBetween('task_date', [$startDate, $endDate]);
        }

        if ($source !== '' && in_array($source, ['atlas', '1618'], true)) {
            $baseQuery->where('ingest_source', $source);
        }

        $matchedWorkerIds = null;
        if ($search !== '') {
            $matchedWorkerIds = AtlasWorker::query()
                ->where('atlas_email', 'like', "%{$search}%")
                ->when($allowedAtlasWorkerIds !== null, fn ($q) => $q->whereIn('id', $allowedAtlasWorkerIds))
                ->pluck('id');

            $baseQuery->where(function ($q) use ($search, $matchedWorkerIds) {
                if ($matchedWorkerIds->isNotEmpty()) {
                    $q->whereIn('atlas_worker_id', $matchedWorkerIds)
                        ->orWhere('task_name', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%");
                } else {
                    $q->where('task_name', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%");
                }
            });
        }

        // Load 1618 worker-level rejection summaries (AutoQA + Processing) when applicable
        $workerSummaries = collect();
        if ($source !== 'atlas' && Schema::hasTable('atlas_worker_rejection_summaries')) {
            $summaryQuery = AtlasWorkerRejectionSummary::query()
                ->where('rejected_hours', '>', 0);

            if ($allowedAtlasWorkerIds !== null) {
                if ($allowedAtlasWorkerIds->isEmpty()) {
                    $summaryQuery->whereRaw('1 = 0');
                } else {
                    $summaryQuery->whereIn('atlas_worker_id', $allowedAtlasWorkerIds);
                }
            }

            if ($startDate && $endDate) {
                $summaryQuery->where('period_start', '<=', $endDate)
                    ->where('period_end', '>=', $startDate);
            }

            if ($search !== '') {
                if ($matchedWorkerIds && $matchedWorkerIds->isNotEmpty()) {
                    $summaryQuery->whereIn('atlas_worker_id', $matchedWorkerIds);
                } else {
                    $summaryQuery->whereRaw('1 = 0');
                }
            }

            $workerSummaries = $summaryQuery
                ->get(['atlas_worker_id', 'rejected_hours', 'reasons', 'main_reason']);
        }

        // 1 & 2. Summary stats + Reasons Given breakdown (pre-aggregated in SQL, cached 60s per scope & filter)
        $cacheKey = 'rejections:summary:v3:' . sha1(json_encode([
            'user_id' => $user->id,
            'is_admin' => $isAdmin,
            'period' => $periodKey,
            'start' => $startDate,
            'end' => $endDate,
            'source' => $source,
            'search' => $search,
            'has_summaries' => $workerSummaries->count(),
        ]));

        $aggregated = app(DashboardCacheService::class)->remember($cacheKey, 60, function () use ($baseQuery, $workerSummaries) {
            $agg = (clone $baseQuery)->toBase()->selectRaw('
                COALESCE(SUM(worked_minutes), 0) as total_worked,
                COALESCE(SUM(approved_minutes), 0) as total_approved,
                COALESCE(SUM(rejected_minutes), 0) as total_rejected,
                COALESCE(SUM(review_minutes), 0) as total_pending,
                COUNT(DISTINCT atlas_worker_id) as total_workers,
                COUNT(DISTINCT CASE WHEN rejected_minutes > 0 THEN atlas_worker_id END) as workers_with_rejections,
                SUM(CASE WHEN rejected_minutes > 0 THEN 1 ELSE 0 END) as rejected_tasks_count
            ')->first();

            $totalWorked = (float) ($agg->total_worked ?? 0);
            $totalRejected = (float) ($agg->total_rejected ?? 0);
            $summary = [
                'total_worked_minutes' => $totalWorked,
                'total_approved_minutes' => (float) ($agg->total_approved ?? 0),
                'total_rejected_minutes' => $totalRejected,
                'total_pending_minutes' => (float) ($agg->total_pending ?? 0),
                'rejected_percent' => $totalWorked > 0 ? round(($totalRejected / $totalWorked) * 100, 1) : 0.0,
                'total_workers' => (int) ($agg->total_workers ?? 0),
                'workers_with_rejections' => (int) ($agg->workers_with_rejections ?? 0),
                'rejected_tasks_count' => (int) ($agg->rejected_tasks_count ?? 0),
            ];

            $groupedRows = (clone $baseQuery)
                ->toBase()
                ->where('rejected_minutes', '>', 0)
                ->select(['atlas_worker_id', 'rejected_minutes', 'source_details', 'notes', 'source_status'])
                ->get();

            $reasonStats = [];
            $workerReasonTotals = [];
            $summaryWorkerIds = [];

            foreach ($workerSummaries as $ws) {
                $awId = (int) $ws->atlas_worker_id;
                $reasonsMap = is_array($ws->reasons) ? $ws->reasons : [];
                $hasAnyReason = false;

                foreach ($reasonsMap as $tag => $hours) {
                    $tag = trim((string) $tag);
                    $mins = round((float) $hours * 60, 2);
                    if ($tag === '' || $mins <= 0) {
                        continue;
                    }
                    $hasAnyReason = true;
                    $summaryWorkerIds[$awId] = true;

                    if (! isset($reasonStats[$tag])) {
                        $reasonStats[$tag] = [
                            'reason' => $tag,
                            'rejected_minutes' => 0.0,
                            'workers' => [],
                            'tasks_count' => 0,
                        ];
                    }
                    $reasonStats[$tag]['rejected_minutes'] += $mins;
                    $reasonStats[$tag]['workers'][$awId] = true;
                    $reasonStats[$tag]['tasks_count']++;

                    $workerReasonTotals[$awId][$tag] = ($workerReasonTotals[$awId][$tag] ?? 0.0) + $mins;
                }

                if (! $hasAnyReason && $ws->main_reason) {
                    $tag = trim((string) $ws->main_reason);
                    $mins = round((float) $ws->rejected_hours * 60, 2);
                    if ($tag !== '' && $mins > 0) {
                        $summaryWorkerIds[$awId] = true;
                        if (! isset($reasonStats[$tag])) {
                            $reasonStats[$tag] = [
                                'reason' => $tag,
                                'rejected_minutes' => 0.0,
                                'workers' => [],
                                'tasks_count' => 0,
                            ];
                        }
                        $reasonStats[$tag]['rejected_minutes'] += $mins;
                        $reasonStats[$tag]['workers'][$awId] = true;
                        $reasonStats[$tag]['tasks_count']++;
                        $workerReasonTotals[$awId][$tag] = ($workerReasonTotals[$awId][$tag] ?? 0.0) + $mins;
                    }
                }
            }

            foreach ($groupedRows as $row) {
                if (isset($summaryWorkerIds[(int) $row->atlas_worker_id])) {
                    continue;
                }
                $mins = (float) $row->rejected_minutes;
                $tags = AtlasTask::extractRejectionReasons($row->source_details, $row->notes, $row->source_status);

                foreach ($tags as $tag) {
                    if (! isset($reasonStats[$tag])) {
                        $reasonStats[$tag] = [
                            'reason' => $tag,
                            'rejected_minutes' => 0.0,
                            'workers' => [],
                            'tasks_count' => 0,
                        ];
                    }
                    $reasonStats[$tag]['rejected_minutes'] += $mins;
                    $reasonStats[$tag]['workers'][$row->atlas_worker_id] = true;
                    $reasonStats[$tag]['tasks_count']++;

                    $workerReasonTotals[$row->atlas_worker_id][$tag] = ($workerReasonTotals[$row->atlas_worker_id][$tag] ?? 0.0) + $mins;
                }
            }

            $reasonsBreakdown = collect($reasonStats)
                ->map(fn (array $item) => [
                    'reason' => $item['reason'],
                    'rejected_minutes' => round($item['rejected_minutes'], 2),
                    'workers_count' => count($item['workers']),
                    'tasks_count' => $item['tasks_count'],
                ])
                ->sortByDesc('rejected_minutes')
                ->values()
                ->all();

            $workerMainReason = [];
            foreach ($workerReasonTotals as $awId => $totals) {
                arsort($totals);
                $topReason = array_key_first($totals);
                $workerMainReason[$awId] = [
                    'reason' => $topReason,
                    'minutes' => round((float) $totals[$topReason], 2),
                ];
            }

            return [
                'summary' => $summary,
                'reasonsBreakdown' => $reasonsBreakdown,
                'workerMainReason' => $workerMainReason,
            ];
        });

        $summary = $aggregated['summary'];
        $reasonsBreakdown = collect($aggregated['reasonsBreakdown']);
        $workerMainReason = $aggregated['workerMainReason'];
        $mainReason = $reasonsBreakdown->first();
        $maxReasonMinutes = $mainReason ? max(1.0, (float) $mainReason['rejected_minutes']) : 1.0;

        // 3. Apply optional reason filter to detail tables
        $filteredQuery = clone $baseQuery;
        if ($selectedReason !== '') {
            $summaryWorkerIdsForReason = $workerSummaries
                ->filter(function ($ws) use ($selectedReason) {
                    $reasons = is_array($ws->reasons) ? $ws->reasons : [];
                    if (array_key_exists($selectedReason, $reasons)) {
                        return true;
                    }

                    return strcasecmp((string) $ws->main_reason, $selectedReason) === 0;
                })
                ->pluck('atlas_worker_id')
                ->unique()
                ->values()
                ->all();

            $summaryCoveredWorkerIds = $workerSummaries
                ->filter(fn ($ws) => ! empty($ws->reasons) || ! empty($ws->main_reason))
                ->pluck('atlas_worker_id')
                ->unique()
                ->values()
                ->all();

            if ($selectedReason === 'Tidak Ada Keterangan') {
                $genericNotesPlaceholders = implode(',', array_fill(0, count(AtlasTask::GENERIC_REJECTION_NOTES), '?'));
                $genericStatusPlaceholders = implode(',', array_fill(0, count(AtlasTask::GENERIC_SOURCE_STATUSES), '?'));

                $filteredQuery->where('rejected_minutes', '>', 0)
                    ->when($summaryCoveredWorkerIds !== [], fn ($q) => $q->whereNotIn('atlas_worker_id', $summaryCoveredWorkerIds))
                    ->where(function ($q) {
                        $q->whereNull('source_details')
                            ->orWhere('source_details', 'not like', '%"rejection_reasons"%')
                            ->orWhere('source_details', 'like', '%"rejection_reasons":null%')
                            ->orWhere('source_details', 'like', '%"rejection_reasons":""%');
                    })
                    ->where(function ($q) use ($genericNotesPlaceholders) {
                        $q->whereNull('notes')
                            ->orWhereRaw('TRIM(notes) = ""')
                            ->orWhereRaw("LOWER(TRIM(notes)) IN ({$genericNotesPlaceholders})", AtlasTask::GENERIC_REJECTION_NOTES);
                    })
                    ->where(function ($q) use ($genericStatusPlaceholders) {
                        $q->whereNull('source_status')
                            ->orWhereRaw('TRIM(source_status) = ""')
                            ->orWhereRaw("LOWER(TRIM(source_status)) IN ({$genericStatusPlaceholders})", AtlasTask::GENERIC_SOURCE_STATUSES);
                    });
            } else {
                $escapeLike = static fn (string $v): string => str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $v);
                $escaped = $escapeLike($selectedReason);
                $lowerReason = strtolower($selectedReason);
                $snakeReason = str_replace(' ', '_', $lowerReason);
                $kebabReason = str_replace(' ', '-', $lowerReason);

                $filteredQuery->where('rejected_minutes', '>', 0)
                    ->where(function ($q) use ($escaped, $lowerReason, $snakeReason, $kebabReason, $summaryWorkerIdsForReason) {
                        $q->where('source_details', 'like', "%{$escaped}%")
                            ->orWhere('notes', 'like', "%{$escaped}%")
                            ->orWhereRaw('LOWER(TRIM(source_status)) IN (?, ?, ?)', [$lowerReason, $snakeReason, $kebabReason]);

                        if ($summaryWorkerIdsForReason !== []) {
                            $q->orWhereIn('atlas_worker_id', $summaryWorkerIdsForReason);
                        }
                    });
            }
        }

        // 4. Tab Data: Workers Breakdown OR Tasks Breakdown
        $workerRows = null;
        $taskRows = null;

        if ($activeTab === 'workers') {
            $workerRows = (clone $filteredQuery)
                ->selectRaw('
                    atlas_worker_id,
                    COALESCE(SUM(worked_minutes), 0) as worked_minutes,
                    COALESCE(SUM(approved_minutes), 0) as approved_minutes,
                    COALESCE(SUM(review_minutes), 0) as review_minutes,
                    COALESCE(SUM(rejected_minutes), 0) as rejected_minutes,
                    COUNT(*) as total_tasks,
                    SUM(CASE WHEN rejected_minutes > 0 THEN 1 ELSE 0 END) as rejected_tasks
                ')
                ->groupBy('atlas_worker_id')
                ->havingRaw('COALESCE(SUM(rejected_minutes), 0) > 0')
                ->orderByDesc('rejected_minutes')
                ->paginate(25)
                ->withQueryString();

            $pageWorkerIds = $workerRows->getCollection()->pluck('atlas_worker_id')->unique()->values();
            $workersMap = $pageWorkerIds->isNotEmpty()
                ? AtlasWorker::whereIn('id', $pageWorkerIds)->get(['id', 'user_id', 'atlas_email'])->keyBy('id')
                : collect();

            $workerRows->getCollection()->transform(function ($row) use ($workersMap, $workerMainReason) {
                $aw = $workersMap->get($row->atlas_worker_id);
                $worked = (float) $row->worked_minutes;
                $approved = (float) $row->approved_minutes;
                $rejected = (float) $row->rejected_minutes;

                return (object) [
                    'atlas_worker_id' => $row->atlas_worker_id,
                    'atlas_email' => $aw?->atlas_email ?? '-',
                    'worked_minutes' => $worked,
                    'approved_minutes' => $approved,
                    'review_minutes' => (float) $row->review_minutes,
                    'rejected_minutes' => $rejected,
                    'approved_percent' => $worked > 0 ? round(($approved / $worked) * 100) : 0,
                    'rejected_percent' => $worked > 0 ? round(($rejected / $worked) * 100, 1) : 0.0,
                    'total_tasks' => (int) $row->total_tasks,
                    'rejected_tasks' => (int) $row->rejected_tasks,
                    'main_reason' => $workerMainReason[$row->atlas_worker_id]['reason'] ?? '-',
                ];
            });
        } else {
            $taskRows = (clone $filteredQuery)
                ->where('rejected_minutes', '>', 0)
                ->with('atlasWorker:id,atlas_email,user_id')
                ->orderByDesc('task_date')
                ->orderByDesc('id')
                ->paginate(25)
                ->withQueryString();
        }

        return view('rejections.index', [
            'isAdmin' => $isAdmin,
            'isTeamParent' => $isTeamParent,
            'partner' => $partner,
            'periodKey' => $periodKey,
            'periodLabel' => $periodLabel,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'search' => $search,
            'selectedReason' => $selectedReason,
            'source' => $source,
            'activeTab' => $activeTab,
            'summary' => $summary,
            'reasonsBreakdown' => $reasonsBreakdown,
            'mainReason' => $mainReason,
            'maxReasonMinutes' => $maxReasonMinutes,
            'workerMainReason' => $workerMainReason,
            'workerRows' => $workerRows ?? new LengthAwarePaginator([], 0, 25),
            'taskRows' => $taskRows ?? new LengthAwarePaginator([], 0, 25),
        ]);
    }

    private function resolveScopedAtlasWorkerIds(User $user, ?Partner $partner, bool $isTeamParent)
    {
        $owners = collect([$partner])->filter();

        if ($isTeamParent && $partner) {
            $teamWorkers = Partner::query()
                ->where('mitra_parent_id', $partner->id)
                ->where('partner_role', Partner::ROLE_WORKER)
                ->with('user:id,email')
                ->get(['id', 'user_id', 'email']);
            $owners = $owners->merge($teamWorkers);
        }

        $userIds = $owners->pluck('user_id')->filter()->push($user->id)->unique()->values();
        $emails = $owners->flatMap(fn ($owner) => [$owner->email, $owner->user?->email])
            ->push($user->email)
            ->filter()
            ->map(fn ($email) => strtolower(trim((string) $email)))
            ->unique()
            ->values();

        return AtlasWorker::query()
            ->where(function ($q) use ($userIds, $emails) {
                $q->whereIn('user_id', $userIds);
                if ($emails->isNotEmpty()) {
                    $q->orWhere(function ($unlinked) use ($userIds, $emails) {
                        $unlinked->whereNull('user_id')
                            ->whereIn(DB::raw('LOWER(atlas_email)'), $emails)
                            ->whereNotIn(
                                DB::raw('LOWER(atlas_email)'),
                                User::whereNotIn('id', $userIds)->selectRaw('LOWER(email)')
                            );
                    });
                }
            })
            ->pluck('id');
    }

    /**
     * @return array{0: string, 1: ?string, 2: ?string, 3: string}
     */
    private function resolvePeriodWindow(Request $request, CalculatePartnerMetricsService $metricsService): array
    {
        $period = (string) $request->input('period', 'current');
        $today = now('Asia/Makassar')->startOfDay();

        if ($period === 'custom' && ($request->filled('start_date') || $request->filled('end_date'))) {
            $start = $request->filled('start_date')
                ? Carbon::parse($request->input('start_date'))->toDateString()
                : null;
            $end = $request->filled('end_date')
                ? Carbon::parse($request->input('end_date'))->toDateString()
                : null;

            if ($start && $end) {
                return ['custom', $start, $end, Carbon::parse($start)->format('d M') . ' - ' . Carbon::parse($end)->format('d M Y')];
            }
            if ($start) {
                return ['custom', $start, $today->toDateString(), 'Sejak ' . Carbon::parse($start)->format('d M Y')];
            }
            if ($end) {
                return ['custom', '2020-01-01', $end, 'Sampai ' . Carbon::parse($end)->format('d M Y')];
            }
        }

        if ($period === 'previous') {
            $prevRef = $today->day <= 15
                ? $today->copy()->subMonthNoOverflow()->day(20)
                : $today->copy()->day(10);
            $range = $metricsService->getBiweeklyTargetRange($prevRef);

            return ['previous', $range['start']->toDateString(), $range['end']->toDateString(), $range['label']];
        }

        if ($period === '30d') {
            $start = $today->copy()->subDays(29);

            return ['30d', $start->toDateString(), $today->toDateString(), '30 Hari Terakhir'];
        }

        if ($period === 'all') {
            return ['all', null, null, 'Semua Waktu'];
        }

        $range = $metricsService->getBiweeklyTargetRange($today);

        return ['current', $range['start']->toDateString(), $range['end']->toDateString(), $range['label']];
    }
}
