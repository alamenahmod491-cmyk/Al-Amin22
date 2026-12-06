<?php

namespace App\Services\Requirements;

/** Pure diff between two requirement rule sets, with severity tagging for notifications. */
class DiffService
{
    private const IMPORTANT = '/(ielts|pte|toefl|gpa|tuition|deadline|min_amount|min_funds|value|required_documents)/i';

    /** @return array<int,array{field_path:string,old_value:mixed,new_value:mixed,severity:string}> */
    public function diff(array $old, array $new): array
    {
        $a = $this->flatten($old);
        $b = $this->flatten($new);
        $out = [];
        foreach (array_unique(array_merge(array_keys($a), array_keys($b))) as $path) {
            $has_a = array_key_exists($path, $a);
            $has_b = array_key_exists($path, $b);
            if ($has_a && $has_b && $a[$path] === $b[$path]) {
                continue;
            }
            $out[] = [
                'field_path' => $path,
                'old_value' => $has_a ? $a[$path] : null,
                'new_value' => $has_b ? $b[$path] : null,
                'severity' => preg_match(self::IMPORTANT, $path) ? 'important' : 'minor',
            ];
        }
        usort($out, fn ($x, $y) => strcmp($x['field_path'], $y['field_path']));
        return $out;
    }

    public function hasImportantChange(array $diff): bool
    {
        foreach ($diff as $d) {
            if ($d['severity'] === 'important') {
                return true;
            }
        }
        return false;
    }

    /** Flatten to dot paths; list items that carry a "key" use it as the segment so reordering is not a change. */
    public function flatten(array $data, string $prefix = ''): array
    {
        $out = [];
        $isList = array_is_list($data);
        foreach ($data as $k => $v) {
            $seg = (string) $k;
            if ($isList && is_array($v) && isset($v['key']) && is_string($v['key'])) {
                $seg = $v['key'];
            }
            $path = $prefix === '' ? $seg : $prefix . '.' . $seg;
            if (is_array($v) && $v !== []) {
                $out += $this->flatten($v, $path);
            } else {
                $out[$path] = $v;
            }
        }
        return $out;
    }
}
