<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany, HasOne, BelongsToMany};

class TimelineEvent extends Model
{
    protected $table = 'application_timeline';
    protected $guarded = [];
    protected function casts(): array
    {
        return ['occurred_at' => 'datetime'];
    }
    public $timestamps = false;
}
