<?php

namespace App\Services\Assessment;

/**
 * Pure, framework-free evaluator for data-driven eligibility rules.
 * Every check resolves to pass | fail | unknown. "unknown" means required
 * information is missing; it is never treated as ineligibility.
 */
class RuleEvaluator
{
    public const PASS = 'pass';
    public const FAIL = 'fail';
    public const UNKNOWN = 'unknown';

    public const MEETS = 'meets_requirements';
    public const POTENTIAL = 'potential_match';
    public const DOES_NOT_MEET = 'does_not_meet_requirements';
    public const INSUFFICIENT = 'insufficient_information';

    /** @return array{status:string,checks:array,missing_info:array} */
    public function evaluate(array $rules, array $input): array
    {
        $checks = [];
        $missing = [];
        foreach ($rules['checks'] ?? [] as $check) {
            $res = $this->evaluateCheck($check, $input);
            $checks[] = $res;
            foreach ($res['missing_fields'] as $f) {
                $missing[$f] = true;
            }
        }
        return [
            'status' => $this->deriveStatus($checks),
            'checks' => $checks,
            'missing_info' => array_keys($missing),
        ];
    }

    public function evaluateCheck(array $check, array $input): array
    {
        $severity = $check['severity'] ?? 'blocking';
        $parts = [];
        $details = [];
        $missing = [];

        foreach (['all_of', 'sub_rules'] as $key) {
            if (!empty($check[$key])) {
                $r = $this->combine(self::all($check[$key], $input, $details, $missing));
                $parts[] = $r;
            }
        }
        if (!empty($check['any_of'])) {
            $local = [];
            $results = [];
            foreach ($check['any_of'] as $cond) {
                $results[] = $this->evalCondition($cond, $input, $local);
            }
            // Alternatives: pass if any branch passes. If at least one branch has
            // data and none pass, the group fails on the evidence on record (a test
            // the client has not taken is not missing information). Only when NO
            // branch has any data is the group unknown.
            $anyPass = in_array(self::PASS, $results, true);
            $allUnknown = !in_array(self::PASS, $results, true) && !in_array(self::FAIL, $results, true);
            $parts[] = $anyPass ? self::PASS : ($allUnknown ? self::UNKNOWN : self::FAIL);
            foreach ($local as $d) {
                $details[] = $d;
                if ($allUnknown && $d['state'] === self::UNKNOWN) {
                    $missing[] = $d['field'];
                }
            }
        }

        if ($parts === []) {
            $state = self::UNKNOWN;
        } elseif (in_array(self::FAIL, $parts, true)) {
            $state = self::FAIL;
        } elseif (in_array(self::UNKNOWN, $parts, true)) {
            $state = self::UNKNOWN;
        } else {
            $state = self::PASS;
        }

        return [
            'key' => $check['key'] ?? 'check',
            'group' => $check['group'] ?? 'general',
            'severity' => $severity,
            'state' => $state,
            'details' => $details,
            'missing_fields' => array_values(array_unique($missing)),
        ];
    }

    private static function all(array $conds, array $input, array &$details, array &$missing): array
    {
        $self = new self();
        $states = [];
        foreach ($conds as $cond) {
            $local = [];
            $states[] = $self->evalCondition($cond, $input, $local);
            foreach ($local as $d) {
                $details[] = $d;
                if ($d['state'] === self::UNKNOWN) {
                    $missing[] = $d['field'];
                }
            }
        }
        return $states;
    }

    private function combine(array $states): string
    {
        if (in_array(self::FAIL, $states, true)) {
            return self::FAIL;
        }
        if (in_array(self::UNKNOWN, $states, true)) {
            return self::UNKNOWN;
        }
        return self::PASS;
    }

    public function evalCondition(array $cond, array $input, array &$details): string
    {
        $field = $cond['field'] ?? '';
        $op = $cond['op'] ?? '==';
        $expected = $cond['value'] ?? null;
        $actual = $this->get($input, $field);

        if ($actual === null || $actual === '' || $actual === []) {
            $state = self::UNKNOWN;
        } else {
            $state = $this->compare($actual, $op, $expected) ? self::PASS : self::FAIL;
        }
        $details[] = compact('field', 'op', 'expected', 'actual', 'state');
        return $state;
    }

    private function compare(mixed $actual, string $op, mixed $expected): bool
    {
        switch ($op) {
            case 'exists':
                return true; // actual is non-empty here
            case 'in':
                return in_array($actual, (array) $expected, false);
            case 'between':
                $e = array_values((array) $expected);
                return count($e) === 2 && is_numeric($actual) && $actual >= $e[0] && $actual <= $e[1];
        }
        if (is_numeric($actual) && is_numeric($expected)) {
            $a = (float) $actual;
            $b = (float) $expected;
        } else {
            $a = $actual;
            $b = $expected;
        }
        return match ($op) {
            '>=' => $a >= $b,
            '<=' => $a <= $b,
            '>' => $a > $b,
            '<' => $a < $b,
            '==' => $a == $b,
            '!=' => $a != $b,
            default => throw new \InvalidArgumentException("Unsupported operator: {$op}"),
        };
    }

    public function get(array $input, string $path): mixed
    {
        $cur = $input;
        foreach (explode('.', $path) as $seg) {
            if (!is_array($cur) || !array_key_exists($seg, $cur)) {
                return null;
            }
            $cur = $cur[$seg];
        }
        return $cur;
    }

    /** blocking fail > blocking unknown > advisory issues > all pass */
    public function deriveStatus(array $checks): string
    {
        $blockFail = $blockUnknown = $advisoryIssue = false;
        foreach ($checks as $c) {
            $blocking = ($c['severity'] ?? 'blocking') === 'blocking';
            if ($c['state'] === self::FAIL) {
                $blocking ? $blockFail = true : $advisoryIssue = true;
            } elseif ($c['state'] === self::UNKNOWN) {
                $blocking ? $blockUnknown = true : $advisoryIssue = true;
            }
        }
        if ($blockFail) {
            return self::DOES_NOT_MEET;
        }
        if ($blockUnknown) {
            return self::INSUFFICIENT;
        }
        return $advisoryIssue ? self::POTENTIAL : self::MEETS;
    }

    /** @return array{state:string,required:float|null,available:float|null} */
    public function evaluateFinancial(?array $rule, array $input, ?float $extraRequired = 0.0): array
    {
        if (!$rule || !isset($rule['min_amount'])) {
            return ['state' => self::UNKNOWN, 'required' => null, 'available' => null];
        }
        $required = (float) $rule['min_amount'] + (float) $extraRequired;
        $available = $this->get($input, $rule['min_funds_field'] ?? 'finance.available_funds');
        if ($available === null || !is_numeric($available)) {
            return ['state' => self::UNKNOWN, 'required' => $required, 'available' => null];
        }
        $state = (float) $available >= $required ? self::PASS : self::FAIL;
        return ['state' => $state, 'required' => $required, 'available' => (float) $available];
    }

    /** @param string[] $required @param string[] $uploaded */
    public function missingDocuments(array $required, array $uploaded): array
    {
        return array_values(array_diff($required, $uploaded));
    }
}
