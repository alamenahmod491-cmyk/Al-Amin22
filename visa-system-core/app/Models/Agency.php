<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany, HasOne, BelongsToMany};

class Agency extends Model
{
    protected $guarded = [];
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }
    public function cases(): HasMany
    {
        return $this->hasMany(VisaCase::class);
    }
    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }
}
