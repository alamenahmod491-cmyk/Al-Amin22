<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Client extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['dob' => 'date'];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function agency(): BelongsTo { return $this->belongsTo(Agency::class); }
    public function passport(): HasOne { return $this->hasOne(ClientPassport::class); }
    public function education(): HasMany { return $this->hasMany(ClientEducation::class); }
    public function languageTests(): HasMany { return $this->hasMany(ClientLanguageTest::class); }
    public function employment(): HasMany { return $this->hasMany(ClientEmployment::class); }
    public function finance(): HasOne { return $this->hasOne(ClientFinance::class); }
    public function travelHistory(): HasMany { return $this->hasMany(ClientTravel::class); }
    public function documents(): HasMany { return $this->hasMany(ClientDocument::class); }
    public function cases(): HasMany { return $this->hasMany(VisaCase::class); }
    public function assessments(): HasMany { return $this->hasMany(Assessment::class); }

    /** Row-level visibility. Used by every list query so nothing leaks by URL or filter. */
    public function scopeVisibleTo(Builder $q, User $u): Builder
    {
        if ($u->isSuperAdmin()) {
            return $q;
        }
        if ($u->isStaff()) {
            return $q->whereHas('cases', fn ($c) => $c->where('assigned_staff_id', $u->id));
        }
        if ($u->isAgency()) {
            return $q->where('agency_id', $u->agency_id ?: 0);
        }
        return $q->where('user_id', $u->id);
    }

    public static function generateCode(): string
    {
        return 'CL-' . date('Y') . '-' . str_pad((string) ((static::withTrashed()->max('id') ?? 0) + 1), 6, '0', STR_PAD_LEFT);
    }
}
