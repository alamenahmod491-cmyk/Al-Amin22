<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany, HasOne, BelongsToMany};

class AssessmentResult extends Model
{
    protected $guarded = [];
    protected function casts(): array
    {
        return ['checks' => 'array', 'missing_info' => 'array', 'missing_documents' => 'array', 'alerts' => 'array'];
    }
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }
    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }
    public function intake(): BelongsTo
    {
        return $this->belongsTo(Intake::class);
    }
}
