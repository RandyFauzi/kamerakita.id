<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AtlasWorkerRejectionSummary extends Model
{
    protected $guarded = [];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'total_hours' => 'float',
        'billable_hours' => 'float',
        'pending_hours' => 'float',
        'rejected_hours' => 'float',
        'rejected_processing_hours' => 'float',
        'rejected_autoqa_hours' => 'float',
        'reasons' => 'array',
        'synced_at' => 'datetime',
    ];

    public function atlasWorker(): BelongsTo
    {
        return $this->belongsTo(AtlasWorker::class);
    }
}
