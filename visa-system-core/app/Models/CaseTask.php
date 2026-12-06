<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany, HasOne, BelongsToMany};

class CaseTask extends Model
{
    protected $table = 'case_tasks';
    protected $guarded = [];
    protected function casts(): array
    {
        return ['due_at' => 'datetime'];
    }
    public function case(): BelongsTo
    {
        return $this->belongsTo(VisaCase::class, 'case_id');
    }
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}
