<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany, HasOne, BelongsToMany};

class AuditLog extends Model
{
    protected $guarded = [];
    protected function casts(): array
    {
        return ['old_values' => 'array', 'new_values' => 'array'];
    }
}
