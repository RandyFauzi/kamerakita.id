<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnnouncementDismissal extends Model
{
    protected $fillable = [
        'announcement_id',
        'user_id',
        'dismissed_at',
        'last_session_id',
        'view_count',
    ];

    protected $casts = [
        'dismissed_at' => 'datetime',
        'view_count' => 'integer',
    ];

    public function announcement(): BelongsTo
    {
        return $this->belongsTo(Announcement::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
