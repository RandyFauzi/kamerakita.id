<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AtlasTask extends Model
{
    protected $guarded = [];

    protected $casts = ['source_observed_at' => 'datetime', 'source_details' => 'array', 'qc_changed_at' => 'datetime'];

    protected static function booted(): void
    {
        $clearCache = function (AtlasTask $task) {
            app(\App\Services\DashboardCacheService::class)
                ->invalidateForAtlasWorker($task->atlas_worker_id);
        };

        static::saved($clearCache);
        static::deleted($clearCache);
    }

    public function getQcDeltaAttribute(): ?array
    {
        if (! $this->qc_changed_at) {
            return null;
        }

        return [
            'approved' => round((float) $this->approved_minutes - (float) $this->prev_approved_minutes, 2),
            'rejected' => round((float) $this->rejected_minutes - (float) $this->prev_rejected_minutes, 2),
        ];
    }

    /**
     * Generic pipeline statuses/reconciliation values that are not actual rejection reasons.
     */
    public const GENERIC_REJECTION_NOTES = ['ok', 'none', 'null', '-', 'n/a', 'na'];

    public const GENERIC_SOURCE_STATUSES = [
        'ok',
        'accepted',
        'approved',
        'billable',
        'pending',
        'under_review',
        'ready_for_review',
        'processing',
        'submitted',
        'reviewed',
        'partially_reviewed',
        'partially reviewed',
        'deferred',
        'rejected',
    ];

    /**
     * Extract normalized rejection reason tags from source_details, notes (reconciliation), or source_status.
     *
     * @param  array|string|null  $sourceDetails
     * @return array<int, string>
     */
    public static function extractRejectionReasons($sourceDetails, ?string $notes = null, ?string $sourceStatus = null): array
    {
        $details = is_string($sourceDetails)
            ? json_decode($sourceDetails, true)
            : (is_array($sourceDetails) ? $sourceDetails : null);

        $rawReasons = $details['rejection_reasons'] ?? null;
        $tags = [];

        if (is_array($rawReasons)) {
            $tags = $rawReasons;
        } elseif (is_string($rawReasons)) {
            $trimmed = trim($rawReasons);
            if ($trimmed !== '' && ! in_array(strtolower($trimmed), self::GENERIC_REJECTION_NOTES, true)) {
                $decoded = str_starts_with($trimmed, '[') ? json_decode($trimmed, true) : null;
                if (is_array($decoded)) {
                    $tags = $decoded;
                } else {
                    $tags = preg_split('/\s*[,;|]\s*/', $trimmed) ?: [];
                }
            }
        }

        $tags = array_values(array_unique(array_filter(
            array_map(static fn ($t) => trim((string) $t), $tags),
            static fn (string $t) => $t !== '' && ! in_array(strtolower($t), self::GENERIC_REJECTION_NOTES, true)
        )));

        if ($tags !== []) {
            return $tags;
        }

        $cleanNotes = trim((string) $notes);
        if ($cleanNotes !== '' && ! in_array(strtolower($cleanNotes), self::GENERIC_REJECTION_NOTES, true)) {
            $noteTags = preg_split('/\s*[,;|]\s*/', $cleanNotes) ?: [];
            $noteTags = array_values(array_unique(array_filter(
                array_map('trim', $noteTags),
                static fn (string $t) => $t !== '' && ! in_array(strtolower($t), self::GENERIC_REJECTION_NOTES, true)
            )));
            if ($noteTags !== []) {
                return $noteTags;
            }
        }

        $cleanStatus = trim((string) $sourceStatus);
        if ($cleanStatus !== '' && ! in_array(strtolower($cleanStatus), self::GENERIC_SOURCE_STATUSES, true)) {
            $formatted = ucwords(str_replace(['_', '-'], ' ', strtolower($cleanStatus)));

            return [$formatted];
        }

        return ['Tidak Ada Keterangan'];
    }

    /**
     * @return array<int, string>
     */
    public function rejectionReasonLabels(): array
    {
        return self::extractRejectionReasons($this->source_details, $this->notes, $this->source_status);
    }

    public function atlasWorker(): BelongsTo
    {
        return $this->belongsTo(AtlasWorker::class);
    }

    public function payroll(): BelongsTo
    {
        return $this->belongsTo(Payroll::class);
    }
}
