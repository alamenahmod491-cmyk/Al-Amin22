<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany, HasOne, BelongsToMany};

class ClientTravel extends Model
{
    protected $table = 'client_travel_history';
    protected $guarded = [];
    protected function casts(): array
    {
        return ['from_date' => 'date', 'to_date' => 'date', 'prior_refusal' => 'boolean'];
    }
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }
}
