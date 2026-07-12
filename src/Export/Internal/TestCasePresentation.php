<?php

declare(strict_types=1);

namespace AtaiKyoukai\Export\Internal;

use AtaiKyoukai\Definition\Definition;
use AtaiKyoukai\Definition\MissingValue;
use AtaiKyoukai\Derivation\TestCase;
use AtaiKyoukai\Export\Locale;
use AtaiKyoukai\Export\ValueFormatter;

/** @internal */
final class TestCasePresentation
{
    /** @return array{string, string} */
    public function splitInputs(Definition $definition, TestCase $case, Locale $locale): array
    {
        $requests = [];
        $preconditions = [];
        $formatter = new ValueFormatter();
        foreach ($case->inputs as $factorId => $value) {
            $factor = $definition->factors[$factorId];
            $name = $locale === Locale::Japanese ? $factor->name : $factor->id;
            $entry = $name . '=' . $formatter->format($value, $locale);
            if (str_starts_with($factor->source->kind->value, 'request.')) {
                $requests[] = $entry;
            } else {
                $preconditions[] = $entry;
            }
        }
        foreach ($case->coverageItems as $item) {
            if (!$item->value instanceof MissingValue) {
                continue;
            }
            $factor = $definition->factors[$item->factorId];
            $name = $locale === Locale::Japanese ? $factor->name : $factor->id;
            $entry = $name . '=' . $formatter->format($item->value, $locale);
            if (str_starts_with($factor->source->kind->value, 'request.')) {
                $requests[] = $entry;
            } else {
                $preconditions[] = $entry;
            }
        }
        return [$requests === [] ? '—' : implode(', ', $requests), $preconditions === [] ? '—' : implode(', ', $preconditions)];
    }

    public function reason(string $position, Locale $locale): string
    {
        $ja = [
            'lower:-1' => '下限直前', 'lower:0' => '下限', 'lower:+1' => '下限直後',
            'upper:-1' => '上限直前', 'upper:0' => '上限', 'upper:+1' => '上限直後',
            'boundary:-1' => '境界直前', 'boundary:0' => '境界', 'boundary:+1' => '境界直後',
            'ep:valid' => '有効代表値', 'ep:invalid' => '無効代表値',
            'ep:present' => '項目あり', 'ep:missing' => '項目なし',
            'ep:non-null' => 'null以外', 'ep:null' => 'null',
        ];
        $en = [
            'lower:-1' => 'Before lower', 'lower:0' => 'Lower', 'lower:+1' => 'After lower',
            'upper:-1' => 'Before upper', 'upper:0' => 'Upper', 'upper:+1' => 'After upper',
            'boundary:-1' => 'Before boundary', 'boundary:0' => 'Boundary', 'boundary:+1' => 'After boundary',
            'ep:valid' => 'Valid example', 'ep:invalid' => 'Invalid example',
            'ep:present' => 'Present', 'ep:missing' => 'Missing',
            'ep:non-null' => 'Non-null', 'ep:null' => 'Null',
        ];
        $known = ($locale === Locale::Japanese ? $ja : $en)[$position] ?? null;
        if ($known !== null) {
            return $known;
        }
        if (str_starts_with($position, 'ep:valid:')) {
            return $locale === Locale::Japanese ? '有効値' : 'Valid value';
        }
        return $position;
    }
}
