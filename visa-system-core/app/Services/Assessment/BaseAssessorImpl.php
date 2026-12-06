<?php

namespace App\Services\Assessment;

use App\Models\Assessment;
use App\Models\Client;
use App\Models\Country;
use App\Models\Program;
use App\Models\User;
use App\Models\VisaCategory;
use Illuminate\Support\Facades\DB;

/**
 * Orchestrates student and visit assessments: build input, load ACTIVE requirement
 * versions, evaluate deterministically, snapshot the exact rules, persist results.
 */
class BaseAssessorImpl extends BaseAssessor
{
    public function runStudent(Client $client, array $prefs, User $by, ?Assessment $parent, ?int $caseId): Assessment
    {
        $input = $this->inputs->forClient($client, $prefs);

        $programs = Program::query()->where('is_active', true)
            ->with(['institution.country', 'intakes'])
            ->whereHas('institution', fn ($q) => $q->where('is_active', true)
                ->when(!empty($prefs['countries']), fn ($w) => $w->whereIn('country_id', $prefs['countries'])))
            ->when(!empty($prefs['level']), fn ($q) => $q->where('level', $prefs['level']))
            ->when(!empty($prefs['course']), fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', '%' . $prefs['course'] . '%')->orWhere('field', 'like', '%' . $prefs['course'] . '%')))
            ->get();

        $studentCat = VisaCategory::where('code', 'student')->value('id');

        return DB::transaction(function () use ($client, $prefs, $by, $parent, $caseId, $input, $programs, $studentCat) {
            $assessment = Assessment::create([
                'client_id' => $client->id, 'case_id' => $caseId, 'type' => 'student', 'status' => 'completed',
                'requested_by' => $by->id, 'input_snapshot' => $input, 'preferences' => $prefs,
                'engine_version' => self::ENGINE_VERSION, 'parent_assessment_id' => $parent?->id,
            ]);

            foreach ($programs as $program) {
                $versions = collect()
                    ->merge($this->activeVersions('country', $program->institution->country_id, $studentCat))
                    ->merge($this->activeVersions('institution', $program->institution_id, $studentCat))
                    ->merge($this->activeVersions('program', $program->id, $studentCat));
                $intakes = $program->intakes
                    ->when(!empty($prefs['intake']), fn ($c) => $c->filter(fn ($i) => stripos($i->term, $prefs['intake']) !== false))
                    ->filter(fn ($i) => $i->status === 'open' && ($i->application_deadline === null || $i->application_deadline->isFuture()))
                    ->values();
                $intakeList = $intakes->isEmpty() ? [null] : $intakes->all();

                foreach ($intakeList as $intake) {
                    if ($versions->isEmpty()) {
                        // Never fabricate: no published requirements means we cannot assess.
                        $assessment->results()->create([
                            'country_id' => $program->institution->country_id, 'institution_id' => $program->institution_id,
                            'program_id' => $program->id, 'intake_id' => $intake?->id,
                            'overall_status' => RuleEvaluator::INSUFFICIENT, 'checks' => [],
                            'missing_info' => ['No published requirements exist for this program yet.'],
                            'notes' => 'No active, verified requirements on file. ' . self::DISCLAIMER,
                        ]);
                        continue;
                    }
                    $this->snapshot($assessment, $versions);
                    $rules = $this->mergeRules($versions);
                    $eval = $this->evaluator->evaluate($rules, $input);
                    $fin = $this->evaluator->evaluateFinancial($rules['financial'], $input, (float) ($program->tuition_amount ?? 0));
                    $missingDocs = $this->evaluator->missingDocuments($rules['required_documents'], $input['documents']['uploaded']);
                    $src = $this->sourceInfo($versions);

                    $status = $eval['status'];
                    if ($status === RuleEvaluator::MEETS && $missingDocs) {
                        $status = RuleEvaluator::POTENTIAL; // admission rules met, but file incomplete
                    }
                    $assessment->results()->create([
                        'country_id' => $program->institution->country_id, 'institution_id' => $program->institution_id,
                        'program_id' => $program->id, 'intake_id' => $intake?->id,
                        'overall_status' => $status, 'checks' => $eval['checks'],
                        'missing_info' => $eval['missing_info'], 'missing_documents' => $missingDocs,
                        'alerts' => $src['unverified'] ? ['Some requirement sources are not marked verified.'] : [],
                        'financial_feasibility' => $fin['state'],
                        'notes' => json_encode(['sources' => $src['sources'], 'verified' => $src['oldest_verified_at'], 'financial' => $fin, 'tuition' => $program->tuition_amount, 'deadline' => $intake?->application_deadline?->toDateString()]) ,
                    ]);
                }
            }
            return $assessment->load('results');
        });
    }

    public function runVisit(Client $client, array $trip, User $by, ?Assessment $parent, ?int $caseId): Assessment
    {
        $input = $this->inputs->forClient($client, $trip);
        $country = Country::findOrFail($trip['country_id']);
        $cat = VisaCategory::where('code', 'visit')->firstOrFail();
        $input['trip'] = [
            'purpose' => $trip['purpose'] ?? null, 'from' => $trip['from'] ?? null, 'to' => $trip['to'] ?? null,
            'days' => (!empty($trip['from']) && !empty($trip['to'])) ? \Carbon\Carbon::parse($trip['from'])->diffInDays(\Carbon\Carbon::parse($trip['to'])) + 1 : null,
            'has_invitation' => (bool) ($trip['has_invitation'] ?? false),
            'has_accommodation' => (bool) ($trip['has_accommodation'] ?? false),
            'has_itinerary' => (bool) ($trip['has_itinerary'] ?? false),
        ];

        return DB::transaction(function () use ($client, $trip, $by, $parent, $caseId, $input, $country, $cat) {
            $assessment = Assessment::create([
                'client_id' => $client->id, 'case_id' => $caseId, 'type' => 'visit', 'status' => 'completed',
                'requested_by' => $by->id, 'input_snapshot' => $input, 'preferences' => $trip,
                'engine_version' => self::ENGINE_VERSION, 'parent_assessment_id' => $parent?->id,
            ]);
            $versions = $this->activeVersions('visa', $country->id, $cat->id);

            if ($versions->isEmpty()) {
                $assessment->results()->create([
                    'country_id' => $country->id, 'overall_status' => 'incomplete', 'checks' => [],
                    'missing_info' => ['No published visit-visa requirements exist for ' . $country->name . ' yet.'],
                    'notes' => self::DISCLAIMER,
                ]);
                return $assessment->load('results');
            }
            $this->snapshot($assessment, $versions);
            $rules = $this->mergeRules($versions);
            $eval = $this->evaluator->evaluate($rules, $input);
            $fin = $this->evaluator->evaluateFinancial($rules['financial'], $input);
            $missingDocs = $this->evaluator->missingDocuments($rules['required_documents'], $input['documents']['uploaded']);
            $alerts = $this->inconsistencies($input);

            // Missing information is NOT ineligibility: it yields "incomplete", never a refusal-style outcome.
            if ($eval['status'] === RuleEvaluator::DOES_NOT_MEET || $alerts) {
                $status = 'needs_consultant_review';
            } elseif ($eval['status'] === RuleEvaluator::INSUFFICIENT || $missingDocs || $fin['state'] === RuleEvaluator::UNKNOWN) {
                $status = 'incomplete';
            } else {
                $status = 'file_ready';
            }
            $assessment->results()->create([
                'country_id' => $country->id, 'overall_status' => $status, 'checks' => $eval['checks'],
                'missing_info' => $eval['missing_info'], 'missing_documents' => $missingDocs, 'alerts' => $alerts,
                'financial_feasibility' => $fin['state'],
                'notes' => json_encode(['sources' => $this->sourceInfo($versions)['sources'], 'financial' => $fin, 'disclaimer' => self::DISCLAIMER]),
            ]);
            return $assessment->load('results');
        });
    }

    /** Deterministic consistency checks only. */
    private function inconsistencies(array $in): array
    {
        $alerts = [];
        $to = $in['trip']['to'] ?? null;
        $exp = $in['passport']['expiry_date'] ?? null;
        if ($exp && $to && \Carbon\Carbon::parse($exp)->lt(\Carbon\Carbon::parse($to)->addMonths(6))) {
            $alerts[] = 'Passport expires less than 6 months after the return date.';
        }
        if (!empty($in['travel']['prior_refusal'])) {
            $alerts[] = 'A previous visa refusal is on record. Consultant review required.';
        }
        if (!empty($in['finance']['has_sponsor']) && !in_array('sponsor_documents', $in['documents']['uploaded'] ?? [], true)) {
            $alerts[] = 'A sponsor is listed but no sponsor documents are uploaded.';
        }
        if (empty($in['finance']['available_funds']) && empty($in['finance']['has_sponsor'])) {
            $alerts[] = 'No bank balance or sponsor information provided.';
        }
        return $alerts;
    }
}
