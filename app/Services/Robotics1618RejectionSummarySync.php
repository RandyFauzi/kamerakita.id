<?php

namespace App\Services;

use App\Models\AtlasWorker;
use App\Models\AtlasWorkerRejectionSummary;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Robotics1618RejectionSummarySync
{
    public function syncFromMetadata(array $metadata): int
    {
        if (! Schema::hasTable('atlas_worker_rejection_summaries')) {
            return 0;
        }

        $buckets = [];

        $current = $metadata['cycles']['current'] ?? null;
        if (is_array($current) && ! empty($current['start']) && ! empty($current['end']) && ! empty($metadata['workers']) && is_array($metadata['workers'])) {
            $buckets[] = [
                'cycle_number' => isset($current['number']) ? (int) $current['number'] : null,
                'start' => $this->normalizeDate($current['start']),
                'end' => $this->normalizeDate($current['end']),
                'workers' => $metadata['workers'],
            ];
        }

        foreach (($metadata['cycles']['closed'] ?? []) as $closed) {
            if (! is_array($closed)) {
                continue;
            }
            $start = $closed['start'] ?? $closed['period_start'] ?? null;
            $end = $closed['end'] ?? $closed['period_end'] ?? null;
            $workers = $closed['workers'] ?? null;
            if ($start && $end && is_array($workers) && $workers !== []) {
                $buckets[] = [
                    'cycle_number' => isset($closed['number']) ? (int) $closed['number'] : (isset($closed['cycle']) ? (int) $closed['cycle'] : null),
                    'start' => $this->normalizeDate($start),
                    'end' => $this->normalizeDate($end),
                    'workers' => $workers,
                ];
            }
        }

        $buckets = array_values(array_filter($buckets, fn (array $b) => $b['start'] !== null && $b['end'] !== null));
        if ($buckets === []) {
            return 0;
        }

        $allEmails = [];
        foreach ($buckets as $bucket) {
            foreach ($bucket['workers'] as $key => $workerRow) {
                if (! is_array($workerRow)) {
                    continue;
                }
                $email = strtolower(trim((string) ($workerRow['email'] ?? (is_string($key) ? $key : ''))));
                if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $allEmails[$email] = true;
                }
            }
        }

        if ($allEmails === []) {
            return 0;
        }

        $emailList = array_keys($allEmails);
        $workersByEmail = AtlasWorker::query()
            ->whereIn(DB::raw('LOWER(atlas_email)'), $emailList)
            ->get()
            ->keyBy(fn (AtlasWorker $w) => strtolower($w->atlas_email));

        foreach ($emailList as $email) {
            if (! $workersByEmail->has($email)) {
                $workersByEmail[$email] = AtlasWorker::firstOrCreate(
                    ['atlas_email' => $email],
                    ['group' => 'ASTRO', 'active' => true]
                );
            }
        }

        $now = now();
        $rows = [];

        foreach ($buckets as $bucket) {
            foreach ($bucket['workers'] as $key => $workerRow) {
                if (! is_array($workerRow)) {
                    continue;
                }
                $email = strtolower(trim((string) ($workerRow['email'] ?? (is_string($key) ? $key : ''))));
                $worker = $workersByEmail->get($email);
                if (! $worker) {
                    continue;
                }

                $reasons = [];
                if (! empty($workerRow['reasons']) && is_array($workerRow['reasons'])) {
                    foreach ($workerRow['reasons'] as $reasonName => $hours) {
                        $cleanName = trim((string) $reasonName);
                        $h = (float) $hours;
                        if ($cleanName !== '' && $h > 0) {
                            $reasons[$cleanName] = round($h, 4);
                        }
                    }
                }

                $mainReason = isset($workerRow['main_reason']) ? trim((string) $workerRow['main_reason']) : null;
                if ($mainReason === '' || $mainReason === null) {
                    if ($reasons !== []) {
                        $sortedReasons = $reasons;
                        arsort($sortedReasons);
                        $mainReason = (string) array_key_first($sortedReasons);
                    } else {
                        $mainReason = null;
                    }
                }

                $rows[] = [
                    'atlas_worker_id' => $worker->id,
                    'cycle_number' => $bucket['cycle_number'],
                    'period_start' => $bucket['start'],
                    'period_end' => $bucket['end'],
                    'total_hours' => round((float) ($workerRow['total'] ?? 0), 4),
                    'billable_hours' => round((float) ($workerRow['billable'] ?? 0), 4),
                    'pending_hours' => round((float) ($workerRow['pending'] ?? 0) + (float) ($workerRow['deferred'] ?? 0), 4),
                    'rejected_hours' => round((float) ($workerRow['rejected'] ?? 0), 4),
                    'rejected_processing_hours' => round((float) ($workerRow['rejected_processing'] ?? 0), 4),
                    'rejected_autoqa_hours' => round((float) ($workerRow['rejected_autoqa'] ?? 0), 4),
                    'reasons' => json_encode($reasons, JSON_THROW_ON_ERROR),
                    'main_reason' => $mainReason,
                    'synced_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            AtlasWorkerRejectionSummary::upsert(
                $chunk,
                ['atlas_worker_id', 'period_start', 'period_end'],
                [
                    'cycle_number',
                    'total_hours',
                    'billable_hours',
                    'pending_hours',
                    'rejected_hours',
                    'rejected_processing_hours',
                    'rejected_autoqa_hours',
                    'reasons',
                    'main_reason',
                    'synced_at',
                    'updated_at',
                ]
            );
        }

        return count($rows);
    }

    private function normalizeDate(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
