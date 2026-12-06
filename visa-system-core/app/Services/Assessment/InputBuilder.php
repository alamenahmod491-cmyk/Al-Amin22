<?php

namespace App\Services\Assessment;

use App\Models\Client;

/** Turns a client's stored profile into the normalized dot-path input the rules read. */
class InputBuilder
{
    private const LEVEL_ORDER = ['ssc' => 1, 'hsc' => 2, 'diploma' => 3, 'bachelor' => 4, 'master' => 5];

    public function forClient(Client $client, array $prefs = []): array
    {
        $client->loadMissing(['education', 'languageTests', 'finance', 'passport', 'employment', 'travelHistory', 'documents.type']);

        $edu = $client->education->sortByDesc(fn ($e) => self::LEVEL_ORDER[$e->level] ?? 0)->first();
        $gapMonths = $client->education->max('study_gap_months');

        $input = [
            'age' => $client->dob ? $client->dob->age : null,
            'nationality' => $client->nationality,
            'residence_country' => $client->residence_country,
            'education' => [
                'highest' => $edu ? [
                    'level' => $edu->level,
                    'gpa' => $edu->gpa,
                    'gpa_scale' => $edu->gpa_scale,
                    'gpa_normalized' => ($edu->gpa !== null && $edu->gpa_scale) ? round($edu->gpa / $edu->gpa_scale * 4.0, 2) : null,
                    'graduation_year' => $edu->graduation_year,
                ] : null,
                'levels' => $client->education->pluck('level')->all(),
                'study_gap_months' => $gapMonths,
            ],
            'language' => $this->language($client),
            'finance' => [
                'available_funds' => $client->finance?->bank_balance,
                'study_budget' => $client->finance?->study_budget ?? ($prefs['budget'] ?? null),
                'annual_income' => $client->finance?->annual_income,
                'currency' => $client->finance?->currency,
                'has_sponsor' => $client->finance?->sponsor_name ? true : false,
            ],
            'passport' => [
                'expiry_date' => $client->passport?->expiry_date?->toDateString(),
            ],
            'employment' => [
                'years' => $this->employmentYears($client),
                'current_monthly_income' => $client->employment->whereNull('end_date')->first()?->monthly_income,
            ],
            'travel' => [
                'prior_refusal' => $client->travelHistory->contains('prior_refusal', true),
                'countries_visited' => $client->travelHistory->pluck('country_id')->filter()->unique()->count(),
            ],
            'documents' => [
                'uploaded' => $client->documents->pluck('type.code')->filter()->unique()->values()->all(),
                'verified' => $client->documents->where('verification_status', 'verified')->pluck('type.code')->filter()->unique()->values()->all(),
            ],
        ];
        return $input;
    }

    private function language(Client $client): array
    {
        $out = [];
        $valid = $client->languageTests->filter(fn ($t) => $t->expires_on === null || $t->expires_on->isFuture());
        foreach (['ielts', 'pte', 'toefl'] as $test) {
            $t = $valid->where('test', $test)->sortByDesc('test_date')->first();
            if (!$t) {
                continue;
            }
            $bands = array_filter([$t->listening, $t->reading, $t->writing, $t->speaking], fn ($v) => $v !== null);
            $out[$test] = [
                'overall' => $t->overall,
                'min_band' => $bands ? min($bands) : null,
                'listening' => $t->listening, 'reading' => $t->reading, 'writing' => $t->writing, 'speaking' => $t->speaking,
            ];
        }
        return $out;
    }

    private function employmentYears(Client $client): ?float
    {
        if ($client->employment->isEmpty()) {
            return null;
        }
        $days = 0;
        foreach ($client->employment as $e) {
            if ($e->start_date) {
                $days += $e->start_date->diffInDays($e->end_date ?? now());
            }
        }
        return round($days / 365, 1);
    }
}
