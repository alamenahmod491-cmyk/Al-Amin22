<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany, HasOne, BelongsToMany};

class ClientPassport extends Model
{
    protected $guarded = [];
    protected function casts(): array
    {
        return ['number' => 'encrypted', 'issue_date' => 'date', 'expiry_date' => 'date'];
    }
}
