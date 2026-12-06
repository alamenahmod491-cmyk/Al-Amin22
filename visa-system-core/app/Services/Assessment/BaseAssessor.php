<?php

namespace App\Services\Assessment;

use App\Models\Assessment;
use App\Models\Requirement;
use App\Models\RequirementVersion;
use Illuminate\Support\Collection;

abstract class BaseAssessor
{
    public const ENGINE_VERSION = '1.0.0';
    public const DISCLAIMER = 'Meeting admission or document requirements does not guarantee visa approval. Results reflect only the requirement versions listed and the information on file.';

    public function __construct(protected RuleEvaluator $evaluator, protected InputBuilder $inputs) {}

    /** The single ACTIVE version for each requirement slot in a scope, optionally for a visa category. */
    protected function activeVersions(string $scopeType, int $scopeId, ?int $visaCategoryId = null): Collection
    {
        return Requirement::query()
            ->where('scope_type', $scopeType)->where('scope_id', $scopeId)
            ->when($visaCategoryId, fn ($q) => $q->where(fn ($w) => $w->where('visa_category_id', $visaCategoryId)->orWhereNull('visa_category_id')))
            ->whereNotNull('current_version_id')
            ->with('currentVersion.sources')
            ->get()
            ->map(fn ($r) => $r->currentVersion)
            ->filter(fn ($v) => $v && $v->status === 'active' && $v->verification_status !== 'needs_recheck')
            ->values();
    }

    /** Merge several versions into one rule set; check keys are prefixed with their scope to stay unique. */
    protected function mergeRules(Collection $versions): array
    {
        $checks = [];
        $docs = [];
        $financial = null;
        foreach ($versions as $v) {
            foreach ($v->rules['checks'] ?? [] as $c) {
                $c['key'] = $v->requirement->scope_type . '.' . ($c['key'] ?? 'check');
                $checks[] = $c;
            }
            $docs = array_merge($docs, $v->required_documents ?? [], $v->rules['required_documents'] ?? []);
            // the most specific (last merged: program/visa after country) financial rule wins
            $financial = $v->rules['financial'] ?? $financial;
        }
        return ['checks' => $checks, 'required_documents' => array_values(array_unique($docs)), 'financial' => $financial];
    }

    protected function snapshot(Assessment $assessment, Collection $versions): void
    {
        $seen = $assessment->snapshots()->pluck('requirement_version_id')->all();
        foreach ($versions as $v) {
            if (in_array($v->id, $seen, true)) {
                continue;
            }
            $assessment->snapshots()->create([
                'requirement_version_id' => $v->id,
                'version_no' => $v->version_no,
                'scope_type' => $v->requirement->scope_type,
                'scope_id' => $v->requirement->scope_id,
                'rules' => $v->rules,
                'required_documents' => $v->required_documents,
                'source_url' => $v->sources->first()?->url,
                'last_verified_at' => $v->last_verified_at,
                'verification_status' => $v->verification_status,
            ]);
        }
    }

    protected function sourceInfo(Collection $versions): array
    {
        $dates = $versions->pluck('last_verified_at')->filter();
        return [
            'sources' => $versions->flatMap(fn ($v) => $v->sources->pluck('url'))->filter()->unique()->values()->all(),
            'oldest_verified_at' => $dates->min()?->toDateString(),
            'unverified' => $versions->where('verification_status', '!=', 'verified')->count() > 0,
        ];
    }
}
