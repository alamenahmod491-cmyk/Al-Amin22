<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany, HasOne, BelongsToMany};

class RequirementVersion extends Model
{
    protected $guarded = [];
    protected function casts(): array
    {
        return ['rules' => 'array', 'required_documents' => 'array', 'effective_date' => 'date', 'last_verified_at' => 'datetime', 'approved_at' => 'datetime', 'published_at' => 'datetime', 'ai_generated' => 'boolean'];
    }
    public function requirement(): BelongsTo
    {
        return $this->belongsTo(Requirement::class);
    }
    public function sources(): HasMany
    {
        return $this->hasMany(RequirementSource::class);
    }
    public function changes(): HasMany
    {
        return $this->hasMany(RequirementChange::class);
    }
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
    public function isEditable(): bool
    {
        return in_array($this->status, ['draft', 'rejected'], true);
    }
}
