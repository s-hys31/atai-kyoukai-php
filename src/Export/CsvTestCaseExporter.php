<?php

declare(strict_types=1);

namespace AtaiKyoukai\Export;

use AtaiKyoukai\Definition\Definition;
use AtaiKyoukai\Derivation\TestCaseBuilder;
use AtaiKyoukai\Export\Internal\TestCasePresentation;

final class CsvTestCaseExporter
{
    /** @param list<\AtaiKyoukai\Derivation\CoverageItem> $items */
    public function export(Definition $definition, array $items, Locale $locale = Locale::Japanese): string
    {
        $stream = fopen('php://temp', 'w+');
        if ($stream === false) {
            throw new \RuntimeException('Cannot open temporary CSV stream.');
        }
        $presentation = new TestCasePresentation();
        $formatter = new ValueFormatter();
        $ja = $locale === Locale::Japanese;
        fputcsv($stream, $ja
            ? ['ケースID', '前提', '変更対象', 'テスト理由', 'リクエスト入力', '事前状態', '網羅項目数']
            : ['Case ID', 'Context', 'Changed factor', 'Reason', 'Request inputs', 'Preconditions', 'Coverage items'], escape: '');
        foreach ((new TestCaseBuilder())->build($definition, $items) as $index => $case) {
            [$requests, $preconditions] = $presentation->splitInputs($definition, $case, $locale);
            $targets = [];
            $reasons = [];
            foreach ($case->coverageItems as $item) {
                $factor = $definition->factors[$item->factorId];
                $targets[] = ($ja ? $factor->name : $factor->id) . '=' . $formatter->format($item->value, $locale);
                $reasons[] = $presentation->reason($item->position, $locale);
            }
            fputcsv($stream, [
                sprintf('TC-%03d', $index + 1),
                $definition->contexts[$case->contextId]->label($locale->value),
                implode(' / ', array_unique($targets)),
                implode(' / ', array_unique($reasons)),
                $requests,
                $preconditions,
                count($case->coverageItems),
            ], escape: '');
        }
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);
        if ($csv === false) {
            throw new \RuntimeException('Cannot read generated CSV.');
        }
        return $csv;
    }
}
