<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany, HasOne, BelongsToMany};

class Requirement extends Model
{
    protected $guarded = [];
    public function versions(): HasMany
    {
        return $this->hasMany(RequirementVersion::class);
    }
    public function currentVersion(): BelongsTo
    {
        return $this->belongsTo(RequirementVersion::class, 'current_version_id');
    }
    public function visaCategory(): BelongsTo
    {
        return $this->belongsTo(VisaCategory::class);
    }
}
