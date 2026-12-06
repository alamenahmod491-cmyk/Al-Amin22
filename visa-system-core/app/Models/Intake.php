<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany, HasOne, BelongsToMany};

class Intake extends Model
{
    protected $guarded = [];
    protected function casts(): array
    {
        return ['start_date' => 'date', 'application_deadline' => 'date'];
    }
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }
}
