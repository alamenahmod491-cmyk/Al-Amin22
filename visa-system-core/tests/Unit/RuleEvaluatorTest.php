<?php

namespace Tests\Unit;

use App\Services\Assessment\RuleEvaluator;
use PHPUnit\Framework\TestCase;

class RuleEvaluatorTest extends TestCase
{
    private function rules(): array
    {
        return [
            'checks' => [
                ['key' => 'english', 'group' => 'english', 'severity' => 'blocking',
                    'any_of' => [
                        ['field' => 'language.ielts.overall', 'op' => '>=', 'value' => 6.5],
                        ['field' => 'language.pte.overall', 'op' => '>=', 'value' => 58],
                    ],
                    'sub_rules' => [['field' => 'language.ielts.min_band', 'op' => '>=', 'value' => 6.0]]],
                ['key' => 'gpa', 'group' => 'academic', 'severity' => 'blocking',
                    'all_of' => [['field' => 'education.highest.gpa_normalized', 'op' => '>=', 'value' => 3.0]]],
                ['key' => 'gap', 'group' => 'academic', 'severity' => 'advisory',
                    'all_of' => [['field' => 'education.study_gap_months', 'op' => '<=', 'value' => 24]]],
            ],
        ];
    }

    private function good(): array
    {
        return [
            'language' => ['ielts' => ['overall' => 7.0, 'min_band' => 6.5]],
            'education' => ['highest' => ['gpa_normalized' => 3.4], 'study_gap_months' => 6],
        ];
    }

    public function test_all_pass_means_meets_requirements(): void
    {
        $r = (new RuleEvaluator())->evaluate($this->rules(), $this->good());
        $this->assertSame(RuleEvaluator::MEETS, $r['status']);
        $this->assertSame([], $r['missing_info']);
    }

    public function test_blocking_failure_means_does_not_meet(): void
    {
        $in = $this->good();
        $in['language']['ielts']['overall'] = 5.5;
        $r = (new RuleEvaluator())->evaluate($this->rules(), $in);
        $this->assertSame(RuleEvaluator::DOES_NOT_MEET, $r['status']);
    }

    public function test_alternative_english_test_can_satisfy_any_of(): void
    {
        $in = $this->good();
        $in['language'] = ['ielts' => ['overall' => 5.0, 'min_band' => 6.0], 'pte' => ['overall' => 60]];
        $r = (new RuleEvaluator())->evaluate($this->rules(), $in);
        $this->assertSame(RuleEvaluator::MEETS, $r['status']);
    }

    public function test_missing_data_is_insufficient_information_not_failure(): void
    {
        $in = $this->good();
        unset($in['education']['highest']);
        $r = (new RuleEvaluator())->evaluate($this->rules(), $in);
        $this->assertSame(RuleEvaluator::INSUFFICIENT, $r['status']);
        $this->assertContains('education.highest.gpa_normalized', $r['missing_info']);
    }

    public function test_real_failure_beats_missing_information(): void
    {
        $in = $this->good();
        $in['language']['ielts']['overall'] = 5.0;
        unset($in['education']['highest']);
        $r = (new RuleEvaluator())->evaluate($this->rules(), $in);
        $this->assertSame(RuleEvaluator::DOES_NOT_MEET, $r['status']);
    }

    public function test_advisory_failure_gives_potential_match(): void
    {
        $in = $this->good();
        $in['education']['study_gap_months'] = 40;
        $r = (new RuleEvaluator())->evaluate($this->rules(), $in);
        $this->assertSame(RuleEvaluator::POTENTIAL, $r['status']);
    }

    public function test_sub_rule_band_minimum_is_enforced(): void
    {
        $in = $this->good();
        $in['language']['ielts']['min_band'] = 5.5;
        $r = (new RuleEvaluator())->evaluate($this->rules(), $in);
        $this->assertSame(RuleEvaluator::DOES_NOT_MEET, $r['status']);
    }

    public function test_no_english_test_at_all_is_insufficient_information(): void
    {
        $in = $this->good();
        unset($in['language']);
        $r = (new RuleEvaluator())->evaluate($this->rules(), $in);
        $this->assertSame(RuleEvaluator::INSUFFICIENT, $r['status']);
        $this->assertContains('language.ielts.overall', $r['missing_info']);
    }

    public function test_operators(): void
    {
        $e = new RuleEvaluator();
        $d = [];
        $this->assertSame('pass', $e->evalCondition(['field' => 'a', 'op' => 'in', 'value' => ['x', 'y']], ['a' => 'x'], $d));
        $this->assertSame('fail', $e->evalCondition(['field' => 'a', 'op' => 'in', 'value' => ['x', 'y']], ['a' => 'z'], $d));
        $this->assertSame('pass', $e->evalCondition(['field' => 'a', 'op' => 'between', 'value' => [1, 5]], ['a' => 3], $d));
        $this->assertSame('fail', $e->evalCondition(['field' => 'a', 'op' => 'between', 'value' => [1, 5]], ['a' => 9], $d));
        $this->assertSame('unknown', $e->evalCondition(['field' => 'a', 'op' => '>=', 'value' => 1], [], $d));
        $this->assertSame('pass', $e->evalCondition(['field' => 'a', 'op' => 'exists'], ['a' => 0], $d));
        $this->assertSame('pass', $e->evalCondition(['field' => 'a', 'op' => '>=', 'value' => 0], ['a' => 0], $d));
    }

    public function test_rules_with_no_checks_are_unknown_not_a_pass(): void
    {
        $e = new RuleEvaluator();
        $res = $e->evaluateCheck(['key' => 'empty'], []);
        $this->assertSame('unknown', $res['state']);
    }

    public function test_financial_and_documents(): void
    {
        $e = new RuleEvaluator();
        $rule = ['min_funds_field' => 'finance.available_funds', 'min_amount' => 20000];
        $this->assertSame('pass', $e->evaluateFinancial($rule, ['finance' => ['available_funds' => 25000]])['state']);
        $this->assertSame('fail', $e->evaluateFinancial($rule, ['finance' => ['available_funds' => 1000]])['state']);
        $this->assertSame('unknown', $e->evaluateFinancial($rule, [])['state']);
        $this->assertSame(['transcript'], $e->missingDocuments(['passport', 'transcript'], ['passport']));
    }
}
