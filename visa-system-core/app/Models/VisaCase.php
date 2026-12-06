<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class VisaCase extends Model
{
    use SoftDeletes;

    protected $table = 'cases';
    protected $guarded = [];

    protected function casts(): array
    {
        return ['follow_up_at' => 'date'];
    }

    public const STATUSES = ['new', 'documents_pending', 'under_review', 'applied', 'offer_received', 'visa_filed', 'approved', 'refused', 'closed'];

    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function agency(): BelongsTo { return $this->belongsTo(Agency::class); }
    public function staff(): BelongsTo { return $this->belongsTo(User::class, 'assigned_staff_id'); }
    public function country(): BelongsTo { return $this->belongsTo(Country::class, 'destination_country_id'); }
    public function visaCategory(): BelongsTo { return $this->belongsTo(VisaCategory::class); }
    public function tasks(): HasMany { return $this->hasMany(CaseTask::class, 'case_id'); }
    public function notes(): HasMany { return $this->hasMany(CaseNote::class, 'case_id'); }
    public function timeline(): HasMany { return $this->hasMany(TimelineEvent::class, 'case_id'); }
    public function payments(): HasMany { return $this->hasMany(Payment::class, 'case_id'); }
    public function assessments(): HasMany { return $this->hasMany(Assessment::class, 'case_id'); }

    public function scopeVisibleTo(Builder $q, User $u): Builder
    {
        if ($u->isSuperAdmin()) {
            return $q;
        }
        if ($u->isStaff()) {
            return $q->where('assigned_staff_id', $u->id);
        }
        if ($u->isAgency()) {
            return $q->where('agency_id', $u->agency_id ?: 0);
        }
        return $q->whereHas('client', fn ($c) => $c->where('user_id', $u->id));
    }

    public function logEvent(string $type, string $description, ?int $actorId = null): void
    {
        $this->timeline()->create(['event_type' => $type, 'description' => $description, 'actor_id' => $actorId]);
    }
}
