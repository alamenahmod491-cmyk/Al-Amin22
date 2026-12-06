<?php

namespace App\Services\Requirements;

use App\Events\RequirementPublished;
use App\Models\AuditLog;
use App\Models\Requirement;
use App\Models\RequirementVersion;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PublishService
{
    public function __construct(private DiffService $diffs) {}

    /** Create a new draft. If the requirement already has a version, clone the latest as the starting point. */
    public function createDraft(Requirement $req, User $by, ?array $rules = null, ?array $requiredDocs = null, array $attrs = []): RequirementVersion
    {
        return DB::transaction(function () use ($req, $by, $rules, $requiredDocs, $attrs) {
            $req = Requirement::whereKey($req->id)->lockForUpdate()->first();
            $latest = $req->versions()->orderByDesc('version_no')->first();
            $v = $req->versions()->create([
                'version_no' => ($latest?->version_no ?? 0) + 1,
                'status' => 'draft',
                'rules' => $rules ?? $latest?->rules ?? ['checks' => []],
                'required_documents' => $requiredDocs ?? $latest?->required_documents ?? [],
                'effective_date' => $attrs['effective_date'] ?? null,
                'change_summary' => $attrs['change_summary'] ?? null,
                'ai_generated' => $attrs['ai_generated'] ?? false,
                'verification_status' => 'unverified',
                'created_by' => $by->id,
            ]);
            $this->audit($by, 'requirement.draft_created', $v);
            return $v;
        });
    }

    public function updateDraft(RequirementVersion $v, User $by, array $data): RequirementVersion
    {
        if (!$v->isEditable()) {
            throw new RuntimeException('Only draft or rejected versions can be edited. Create a new version instead.');
        }
        $v->update($data + ['status' => 'draft']);
        $this->audit($by, 'requirement.draft_updated', $v);
        return $v;
    }

    public function submitForReview(RequirementVersion $v, User $by): void
    {
        if (!$v->isEditable()) {
            throw new RuntimeException('Version is not in an editable state.');
        }
        if (empty($v->rules['checks']) && empty($v->required_documents)) {
            throw new RuntimeException('A version with no rules and no required documents cannot be submitted.');
        }
        $v->update(['status' => 'in_review']);
        $this->audit($by, 'requirement.submitted', $v);
    }

    public function approve(RequirementVersion $v, User $by): void
    {
        if ($v->status !== 'in_review') {
            throw new RuntimeException('Only versions in review can be approved.');
        }
        if (Setting::get('requirements.four_eyes', true) && $v->created_by === $by->id) {
            throw new RuntimeException('The creator cannot approve their own version (four-eyes rule).');
        }
        // AI-extracted content must be human-verified with a source before it can go live.
        if ($v->ai_generated && ($v->verification_status !== 'verified' || $v->sources()->count() === 0)) {
            throw new RuntimeException('AI-generated requirements need a source and manual verification before approval.');
        }
        $v->update(['status' => 'approved', 'approved_by' => $by->id, 'approved_at' => now()]);
        $this->audit($by, 'requirement.approved', $v);
    }

    public function reject(RequirementVersion $v, User $by, string $reason): void
    {
        if ($v->status !== 'in_review') {
            throw new RuntimeException('Only versions in review can be rejected.');
        }
        $v->update(['status' => 'rejected', 'change_summary' => trim(($v->change_summary ?? '') . "\nRejected: " . $reason)]);
        $this->audit($by, 'requirement.rejected', $v);
    }

    /** Atomically make an approved version the single active version. */
    public function publish(RequirementVersion $v, User $by): RequirementVersion
    {
        return DB::transaction(function () use ($v, $by) {
            $req = Requirement::whereKey($v->requirement_id)->lockForUpdate()->first();
            $v = RequirementVersion::whereKey($v->id)->lockForUpdate()->first();
            if ($v->status !== 'approved') {
                throw new RuntimeException('Only approved versions can be published.');
            }
            $old = $req->versions()->where('status', 'active')->first();
            if ($old) {
                $old->update(['status' => 'superseded', 'active_flag' => null]);
            }
            $v->update(['status' => 'active', 'active_flag' => true, 'published_at' => now()]);
            $req->update(['current_version_id' => $v->id]);

            $diff = $old ? $this->diffs->diff($old->rules ?? [], $v->rules ?? []) : [];
            foreach ($diff as $d) {
                $v->changes()->create($d);
            }
            $important = $old === null || $this->diffs->hasImportantChange($diff);
            $this->audit($by, 'requirement.published', $v);
            RequirementPublished::dispatch($v, $important);
            return $v;
        });
    }

    public function archive(RequirementVersion $v, User $by): void
    {
        DB::transaction(function () use ($v, $by) {
            $wasActive = $v->status === 'active';
            $v->update(['status' => 'archived', 'active_flag' => null]);
            if ($wasActive) {
                $v->requirement()->update(['current_version_id' => null]);
            }
            $this->audit($by, 'requirement.archived', $v);
        });
    }

    private function audit(User $by, string $action, RequirementVersion $v): void
    {
        AuditLog::create([
            'user_id' => $by->id, 'action' => $action,
            'auditable_type' => RequirementVersion::class, 'auditable_id' => $v->id,
            'new_values' => ['status' => $v->status, 'version_no' => $v->version_no],
            'ip' => request()?->ip(), 'user_agent' => substr((string) request()?->userAgent(), 0, 255),
        ]);
    }
}
