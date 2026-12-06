<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany, HasOne, BelongsToMany};

class RequirementSource extends Model
{
    protected $guarded = [];
    protected function casts(): array
    {
        return ['retrieved_at' => 'datetime'];
    }
    public function version(): BelongsTo
    {
        return $this->belongsTo(RequirementVersion::class, 'requirement_version_id');
    }
}
