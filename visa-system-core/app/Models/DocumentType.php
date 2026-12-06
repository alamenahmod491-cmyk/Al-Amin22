<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany, HasOne, BelongsToMany};

class DocumentType extends Model
{
    protected $guarded = [];
    protected function casts(): array
    {
        return ['requires_expiry' => 'boolean'];
    }
}
