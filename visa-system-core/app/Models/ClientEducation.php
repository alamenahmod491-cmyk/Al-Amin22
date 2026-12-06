<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany, HasOne, BelongsToMany};

class ClientEducation extends Model
{
    protected $table = 'client_education';
    protected $guarded = [];
    protected function casts(): array
    {
        return ['gpa' => 'float', 'gpa_scale' => 'float'];
    }
}
