<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

class SystemErrorLog extends Model
{
    use MassPrunable;

    protected $fillable = [
        'fingerprint',
        'exception_class',
        'message',
        'file',
        'line',
        'occurrences',
        'context_json',
        'last_seen_at',
        'resolved_at',
    ];

    protected $casts = [
        'line' => 'integer',
        'occurrences' => 'integer',
        'context_json' => 'array',
        'last_seen_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    public function prunable(): Builder
    {
        $days = max(1, (int) config('error_alert.prune_days', 30));

        return static::where('last_seen_at', '<', now()->subDays($days));
    }
}
