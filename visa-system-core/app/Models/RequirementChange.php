<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany, HasOne, BelongsToMany};

class RequirementChange extends Model
{
    protected $guarded = [];
    protected function casts(): array
    {
        return ['old_value' => 'array', 'new_value' => 'array'];
    }
}
