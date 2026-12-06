<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany, HasOne, BelongsToMany};

class AssessmentRuleSnapshot extends Model
{
    protected $guarded = [];
    protected function casts(): array
    {
        return ['rules' => 'array', 'required_documents' => 'array', 'last_verified_at' => 'datetime'];
    }
}
