<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany, HasOne, BelongsToMany};

class ClientEmployment extends Model
{
    protected $table = 'client_employment';
    protected $guarded = [];
    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date'];
    }
}
