<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany, HasOne, BelongsToMany};

class ClientLanguageTest extends Model
{
    protected $guarded = [];
    protected function casts(): array
    {
        return ['overall' => 'float', 'listening' => 'float', 'reading' => 'float', 'writing' => 'float', 'speaking' => 'float', 'test_date' => 'date', 'expires_on' => 'date'];
    }
}
