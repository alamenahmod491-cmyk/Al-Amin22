<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany, HasOne, BelongsToMany};
use Illuminate\Database\Eloquent\SoftDeletes;

class Institution extends Model
{
    protected $guarded = [];
    use SoftDeletes;

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }
    public function programs(): HasMany
    {
        return $this->hasMany(Program::class);
    }
}
