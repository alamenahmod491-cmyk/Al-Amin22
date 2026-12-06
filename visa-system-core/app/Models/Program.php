<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany, HasOne, BelongsToMany};
use Illuminate\Database\Eloquent\SoftDeletes;

class Program extends Model
{
    protected $guarded = [];
    use SoftDeletes;

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }
    public function intakes(): HasMany
    {
        return $this->hasMany(Intake::class);
    }
}
