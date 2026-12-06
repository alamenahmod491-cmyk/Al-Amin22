<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assessment extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['input_snapshot' => 'array', 'preferences' => 'array', 'published' => 'boolean'];
    }

    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function requester(): BelongsTo { return $this->belongsTo(User::class, 'requested_by'); }
    public function parent(): BelongsTo { return $this->belongsTo(self::class, 'parent_assessment_id'); }
    public function results(): HasMany { return $this->hasMany(AssessmentResult::class); }
    public function snapshots(): HasMany { return $this->hasMany(AssessmentRuleSnapshot::class); }

    /** Clients and agencies only see assessments staff have published. */
    public function scopeVisibleTo(Builder $q, User $u): Builder
    {
        if ($u->isSuperAdmin()) {
            return $q;
        }
        if ($u->isStaff()) {
            return $q->whereHas('client.cases', fn ($c) => $c->where('assigned_staff_id', $u->id));
        }
        if ($u->isAgency()) {
            return $q->where('published', true)->whereHas('client', fn ($c) => $c->where('agency_id', $u->agency_id ?: 0));
        }
        return $q->where('published', true)->whereHas('client', fn ($c) => $c->where('user_id', $u->id));
    }
}
