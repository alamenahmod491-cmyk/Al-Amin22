<?php

namespace Tests\Unit;

use App\Services\Requirements\DiffService;
use PHPUnit\Framework\TestCase;

class DiffServiceTest extends TestCase
{
    private function rules(float $ielts = 6.5, int $gap = 24): array
    {
        return ['checks' => [
            ['key' => 'english', 'any_of' => [['field' => 'language.ielts.overall', 'op' => '>=', 'value' => $ielts]]],
            ['key' => 'gap', 'severity' => 'advisory', 'all_of' => [['field' => 'education.study_gap_months', 'op' => '<=', 'value' => $gap]]],
        ]];
    }

    public function test_identical_rules_have_no_diff(): void
    {
        $this->assertCount(0, (new DiffService())->diff($this->rules(), $this->rules()));
    }

    public function test_changed_ielts_threshold_is_detected_as_important(): void
    {
        $d = (new DiffService())->diff($this->rules(6.5), $this->rules(7.0));
        $this->assertCount(1, $d);
        $this->assertSame('checks.english.any_of.0.value', $d[0]['field_path']);
        $this->assertSame(6.5, $d[0]['old_value']);
        $this->assertSame(7.0, $d[0]['new_value']);
        $this->assertSame('important', $d[0]['severity']);
        $this->assertTrue((new DiffService())->hasImportantChange($d));
    }

    public function test_reordering_checks_is_not_a_change(): void
    {
        $r = $this->rules();
        $swapped = ['checks' => array_reverse($r['checks'])];
        $this->assertCount(0, (new DiffService())->diff($r, $swapped));
    }

    public function test_added_check_is_reported(): void
    {
        $new = $this->rules();
        $new['checks'][] = ['key' => 'age', 'all_of' => [['field' => 'age', 'op' => '<=', 'value' => 35]]];
        $d = (new DiffService())->diff($this->rules(), $new);
        $this->assertTrue(count($d) >= 1);
        $this->assertSame(null, $d[0]['old_value']);
    }
}
