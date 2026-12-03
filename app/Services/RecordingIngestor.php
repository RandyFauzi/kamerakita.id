<?php

namespace App\Services;

use App\Models\AtlasTask;
use App\Models\AtlasWorker;
use App\Models\Partner;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class RecordingIngestor
{
    public function ingest(array $payload, string $source): array
    {
        $hasTracking = Schema::hasColumn('atlas_tasks', 'source_observed_at') && Schema::hasTable('recording_import_runs');
        $hasQcTracking = $hasTracking && Schema::hasColumn('atlas_tasks', 'qc_changed_at');
        if ($source === '1618' && ! $hasTracking) {
            throw new \RuntimeException('Recording source migration has not been applied.');
        }

        $rules = [
            'observed_at' => [($source === '1618' ? 'required' : 'sometimes'), 'date', 'before_or_equal:'.now()->addMinutes(5)->toIso8601String()],
            'records' => 'required|array|min:1|max:500',
            'records.*' => 'required|array',
            'records.*.record_id' => 'required|string|regex:/^[a-fA-F0-9]{24}$/|distinct:ignore_case',
            'records.*.participant' => 'required|email|max:255',
            'records.*.task' => 'required|string|max:255',
            'records.*.recorded_utc' => 'required|date',
            'records.*.status' => 'nullable|string|max:255',
            'records.*.reconciliation' => 'nullable|string|max:20000',
            'records.*.submitted_utc' => 'nullable|date',
            'records.*.reviewed_utc' => 'nullable|date',
            'records.*.rejection_reasons' => 'nullable|string|max:20000',
            'records.*.pay_period_start' => 'nullable|date',
        ];
        foreach (['duration_min', 'duration_sec', 'billable_min', 'billable_hours',
            'pending_min', 'pending_hours', 'rejected_min', 'rejected_hours',
            'deferred_min', 'deferred_hours'] as $field) {
            $rules["records.*.$field"] = 'sometimes|required|numeric|min:0|max:10000000';
        }
        if ($source === '1618') {
            $rules += [
                'import.id' => 'required|uuid', 'import.snapshot_hash' => 'required|string|size:64|regex:/^[a-f0-9]+$/',
                'import.total_records' => 'required|integer|min:1|max:1000000',
                'import.total_batches' => 'required|integer|min:1|max:2000',
                'import.batch_index' => 'required|integer|min:0|max:1999',
                'import.metadata' => 'required|array',
                'import.metadata.from' => 'required|date_format:Y-m-d',
                'import.metadata.to' => 'required|date_format:Y-m-d|after_or_equal:import.metadata.from',
                'import.metadata.generated_utc' => 'required|date',
            ];
        }
        $validated = Validator::make($payload, $rules)->validate();
        $records = $validated['records'];
        $observed = (isset($validated['observed_at']) ? CarbonImmutable::parse($validated['observed_at'])->utc() : CarbonImmutable::now('UTC'))->startOfSecond();
        $import = $validated['import'] ?? null;
        if ($import && ($import['batch_index'] >= $import['total_batches'] || $import['total_batches'] !== (int) ceil($import['total_records'] / 500))) {
            throw ValidationException::withMessages(['import' => 'Invalid batch manifest.']);
        }
        foreach ($records as $i => $record) {
            foreach ([['duration_min', 'duration_sec'], ['billable_min', 'billable_hours'],
                ['pending_min', 'pending_hours'], ['rejected_min', 'rejected_hours'],
                ['deferred_min', 'deferred_hours']] as [$minutes, $alternate]) {
                if (! array_key_exists($minutes, $record) && ! array_key_exists($alternate, $record)) {
                    throw ValidationException::withMessages(["records.$i.$minutes" => 'Explicit duration is required; missing data cannot be inferred as rejected.']);
                }
            }
        }

        $dirtyWorkerIds = [];
        $result = DB::transaction(function () use ($records, $source, $observed, $import, $hasTracking, $hasQcTracking, &$dirtyWorkerIds) {
            $written = 0;
            $skipped = 0;
            $payloadHash = hash('sha256', json_encode($records, JSON_THROW_ON_ERROR));
            if ($import) {
                DB::table('recording_import_runs')->insertOrIgnore([
                    'id' => $import['id'], 'source' => $source, 'snapshot_hash' => $import['snapshot_hash'],
                    'observed_at' => $observed->format('Y-m-d H:i:s'), 'expected_records' => $import['total_records'],
                    'expected_batches' => $import['total_batches'], 'metadata' => json_encode($import['metadata'], JSON_THROW_ON_ERROR),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                $run = DB::table('recording_import_runs')->where('id', $import['id'])->lockForUpdate()->first();
                if ($run->source !== $source || $run->snapshot_hash !== $import['snapshot_hash'] || $run->observed_at !== $observed->format('Y-m-d H:i:s') || (int) $run->expected_records !== $import['total_records'] || (int) $run->expected_batches !== $import['total_batches'] || json_decode($run->metadata, true) !== $import['metadata']) {
                    throw ValidationException::withMessages(['import' => 'Import manifest changed; use a new import ID.']);
                }
                $receipt = DB::table('recording_import_batches')->where('import_id', $import['id'])->where('batch_index', $import['batch_index'])->first();
                if ($receipt) {
                    if ($receipt->payload_hash !== $payloadHash) {
                        throw ValidationException::withMessages(['import' => 'Batch contents changed after acknowledgement.']);
                    }

                    return ['written' => (int) $receipt->written, 'skipped' => (int) $receipt->skipped];
                }
                $expectedCount = min(500, $import['total_records'] - $import['batch_index'] * 500);
                if (count($records) !== $expectedCount) {
                    throw ValidationException::withMessages(['records' => 'Incomplete import batch.']);
                }
                $ids = array_map('strtolower', array_column($records, 'record_id'));
                foreach (DB::table('recording_import_batches')->where('import_id', $import['id'])->pluck('record_ids') as $priorIds) {
                    if (array_intersect($ids, json_decode($priorIds, true))) {
                        throw ValidationException::withMessages(['records' => 'Duplicate recording across import batches.']);
                    }
                }
            }
            $tasksById = AtlasTask::whereIn('atlas_task_id', array_map('strtolower', array_column($records, 'record_id')))
                ->orderBy('atlas_task_id')->lockForUpdate()->get()->groupBy('atlas_task_id');

            $uniqueEmails = array_values(array_unique(array_map(
                fn ($rec) => strtolower(trim((string) $rec['participant'])),
                $records
            )));
            $workersByEmail = $uniqueEmails
                ? AtlasWorker::whereIn('atlas_email', $uniqueEmails)
                    ->get()
                    ->keyBy(fn (AtlasWorker $w) => strtolower($w->atlas_email))
                    ->all()
                : [];

            $emailsToResolve = [];
            foreach ($uniqueEmails as $em) {
                if (! isset($workersByEmail[$em]) || ! $workersByEmail[$em]->user_id) {
                    $emailsToResolve[] = $em;
                }
            }

            $userIdsByEmail = [];
            if ($emailsToResolve) {
                $isMysql = DB::connection()->getDriverName() === 'mysql';
                $userRows = $isMysql
                    ? User::whereIn('email', $emailsToResolve)->get(['id', 'email'])
                    : User::whereIn(DB::raw('LOWER(email)'), $emailsToResolve)->get(['id', 'email']);
                foreach ($userRows as $u) {
                    $userIdsByEmail[strtolower($u->email)][] = $u->id;
                }

                $partnerRows = $isMysql
                    ? Partner::whereIn('email', $emailsToResolve)->whereNotNull('user_id')->get(['email', 'user_id'])
                    : Partner::whereIn(DB::raw('LOWER(email)'), $emailsToResolve)->whereNotNull('user_id')->get(['email', 'user_id']);
                foreach ($partnerRows as $p) {
                    $userIdsByEmail[strtolower($p->email)][] = $p->user_id;
                }
            }

            $resolvedWorkerEmails = [];
            foreach ($records as $i => $rec) {
                $minutes = static fn (string $minuteKey, string $hourKey): float => round(isset($rec[$minuteKey]) ? (float) $rec[$minuteKey] : (float) $rec[$hourKey] * 60, 6);
                $approved = $minutes('billable_min', 'billable_hours');
                $pending = round($minutes('pending_min', 'pending_hours') + $minutes('deferred_min', 'deferred_hours'), 6);
                $rejected = $minutes('rejected_min', 'rejected_hours');
                $deferred = 0.0;
                $total = round(isset($rec['duration_min']) ? (float) $rec['duration_min'] : (float) $rec['duration_sec'] / 60, 6);
                $recordedUtc = CarbonImmutable::parse($rec['recorded_utc'], 'UTC');
                $localTaskDate = $recordedUtc->timezone('Asia/Makassar')->toDateString();
                $id = strtolower($rec['record_id']);
                $matches = $tasksById->get($id, collect());
                if ($matches->count() > 1) {
                    throw ValidationException::withMessages(["records.$i.record_id" => 'Duplicate recording ID exists; reconcile before syncing.']);
                }
                $task = $matches->first() ?? new AtlasTask(['atlas_task_id' => $id]);
                if ($hasTracking && $task->exists) {
                    $previous = $task->source_observed_at ?? $task->updated_at;
                    if ($previous && ($observed->lessThan($previous) || ($observed->equalTo($previous) && $source === '1618' && $task->ingest_source === 'atlas'))) {
                        $skipped++;

                        continue;
                    }
                }
                $email = strtolower(trim($rec['participant']));
                $alreadyResolved = isset($resolvedWorkerEmails[$email]);
                $worker = $workersByEmail[$email] ?? null;
                if (! $worker) {
                    $worker = AtlasWorker::firstOrCreate(['atlas_email' => $email], ['group' => 'ASTRO', 'active' => true]);
                    $workersByEmail[$email] = $worker;
                }
                if (! $alreadyResolved && ! $worker->user_id) {
                    $users = collect($userIdsByEmail[$email] ?? [])->unique()->values();
                    if ($users->count() > 1) {
                        throw ValidationException::withMessages([
                            "records.$i.participant" => "Email {$email} maps to multiple accounts (user IDs: " . $users->implode(', ') . '); resolve account mapping before importing.',
                        ]);
                    } elseif ($users->count() === 1) {
                        $worker->update(['user_id' => $users->first()]);
                    }
                }
                $resolvedWorkerEmails[$email] = true;
                $status = 'UNDER_REVIEW';
                if ($approved > 0) {
                    $status = ($pending + $deferred + $rejected > 0) ? 'PARTIALLY_APPROVED' : 'APPROVED';
                } elseif ($deferred > 0 && $pending == 0 && $rejected == 0) {
                    $status = 'DEFERRED';
                } elseif ($rejected > 0 && $pending == 0 && $deferred == 0) {
                    $status = 'REJECTED';
                }
                $values = [
                    'atlas_worker_id' => $worker->id,
                    'task_date' => $localTaskDate,
                    'recorded_at' => $recordedUtc->format('Y-m-d H:i:s'),
                    'task_name' => $rec['task'],
                    'worked_minutes' => $total,
                    'approved_minutes' => $approved,
                    'rejected_minutes' => $rejected,
                    'review_minutes' => $pending,
                    'deferred_minutes' => $deferred,
                    'billable_minutes' => $approved,
                    'status' => $status,
                    'source_status' => $rec['status'] ?? null,
                    'notes' => $rec['reconciliation'] ?? null,
                ];
                if ($hasTracking) {
                    $values += [
                        'ingest_source' => $source,
                        'source_observed_at' => $observed,
                        'source_details' => array_intersect_key($rec, array_flip(['submitted_utc', 'reviewed_utc', 'rejection_reasons', 'pay_period_start'])),
                    ];
                }
                // First observation is a baseline; only real subsequent QC changes get an arrow.
                if ($hasQcTracking && $task->exists &&
                    (abs((float) $task->approved_minutes - $approved) >= 0.01 ||
                     abs((float) $task->rejected_minutes - $rejected) >= 0.01)) {
                    $values += ['prev_approved_minutes' => $task->approved_minutes,
                        'prev_rejected_minutes' => $task->rejected_minutes, 'qc_changed_at' => now()];
                }
                $task->fill($values);
                if ($task->isDirty()) {
                    AtlasTask::withoutEvents(fn () => $task->save());
                    $dirtyWorkerIds[$worker->id] = true;
                    $written++;
                } else {
                    $skipped++;
                }
            }
            if ($workersByEmail) {
                AtlasWorker::whereIn('id', array_map(fn ($worker) => $worker->id, $workersByEmail))->update(['last_synced_at' => now()]);
            }
            if ($import) {
                DB::table('recording_import_batches')->insert([
                    'import_id' => $import['id'], 'batch_index' => $import['batch_index'], 'payload_hash' => $payloadHash,
                    'records' => count($records), 'written' => $written, 'skipped' => $skipped,
                    'record_ids' => json_encode($ids, JSON_THROW_ON_ERROR),
                ]);
                $batches = DB::table('recording_import_batches')->where('import_id', $import['id']);
                if ((clone $batches)->count() === $import['total_batches'] && (int) (clone $batches)->sum('records') === $import['total_records']) {
                    DB::table('recording_import_runs')->where('id', $import['id'])->update(['completed_at' => now(), 'updated_at' => now()]);
                }
            }

            return compact('written', 'skipped');
        }, 5);

        if ($result['written'] > 0) {
            $cache = app(DashboardCacheService::class);
            foreach (array_keys($dirtyWorkerIds) as $atlasWorkerId) {
                $cache->invalidateForAtlasWorker((int) $atlasWorkerId);
            }
        }

        return ['status' => 'success', 'count' => count($records)] + $result;
    }
}
