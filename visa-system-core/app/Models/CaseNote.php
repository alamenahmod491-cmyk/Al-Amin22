<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany, HasOne, BelongsToMany};

class CaseNote extends Model
{
    protected $table = 'case_notes';
    protected $guarded = [];
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
