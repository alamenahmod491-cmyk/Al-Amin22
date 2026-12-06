<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany, HasOne, BelongsToMany};

class ClientFinance extends Model
{
    protected $guarded = [];
    protected function casts(): array
    {
        return ['bank_balance' => 'float', 'study_budget' => 'float', 'annual_income' => 'float', 'as_of_date' => 'date'];
    }
}
