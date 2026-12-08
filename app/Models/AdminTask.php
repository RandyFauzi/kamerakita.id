<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'board_id',
    'title',
    'description',
    'status',
    'priority',
    'position',
    'start_date',
    'due_date',
    'labels',
    'pic_id',
    'created_by',
])]
class AdminTask extends Model
{
    public const STATUSES = [
        'backlog' => 'Development',
        'ready' => 'Siap',
        'in_progress' => 'Dikerjakan',
        'review' => 'Perlu Review',
        'done' => 'Selesai',
        'blocked' => 'Terhambat',
    ];

    public const PRIORITIES = [
        'low' => 'Rendah',
        'normal' => 'Normal',
        'high' => 'Tinggi',
        'urgent' => 'Mendesak',
    ];

    protected function casts(): array
    {
        return [
            'labels' => 'array',
            'start_date' => 'date:Y-m-d',
            'due_date' => 'date:Y-m-d',
            'position' => 'integer',
        ];
    }

    public function board(): BelongsTo
    {
        return $this->belongsTo(AdminBoard::class, 'board_id');
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function checklists(): HasMany
    {
        return $this->hasMany(AdminTaskChecklist::class, 'task_id')->orderBy('position')->orderBy('id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(AdminTaskComment::class, 'task_id')->latest('created_at')->latest('id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(AdminTaskActivity::class, 'task_id')->latest('created_at')->latest('id');
    }
}
