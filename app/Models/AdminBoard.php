<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'description', 'color', 'created_by'])]
class AdminBoard extends Model
{
    public function tasks(): HasMany
    {
        return $this->hasMany(AdminTask::class, 'board_id')->orderBy('position')->orderBy('id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(AdminTaskActivity::class, 'board_id')->latest('created_at')->latest('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
