<?php

declare(strict_types=1);

namespace AtaiKyoukai\Export;

use AtaiKyoukai\Definition\Definition;
use AtaiKyoukai\Derivation\TestCaseBuilder;
use AtaiKyoukai\Derivation\DerivationResult;
use AtaiKyoukai\Export\Internal\TestCasePresentation;

final class CsvTestCaseExporter
{
    public function export(Definition $definition, DerivationResult $result, Locale $locale = Locale::Japanese): string
    {
        $stream = fopen('php://temp', 'w+'); if ($stream === false) { throw new \RuntimeException('Cannot open temporary CSV stream.'); }
        $presentation = new TestCasePresentation(); $formatter = new ValueFormatter(); $ja = $locale === Locale::Japanese;
        fputcsv($stream, $ja ? ['ケースID', '前提', '変更した分析軸', 'テスト理由', 'リクエスト入力', '事前Fixture', '期待結果', '網羅項目数'] : ['Case ID', 'Context', 'Changed dimensions', 'Reason', 'Request inputs', 'Fixture', 'Expectations', 'Coverage items'], escape: '');
        foreach ((new TestCaseBuilder())->build($definition, $result->coverageItems) as $index => $case) {
            [$requests, $preconditions] = $presentation->splitFixture($definition, $case, $locale); $targets = []; $reasons = [];
            foreach ($case->coverageItems as $item) { $dimension = $definition->dimensions[$item->dimensionId]; $targets[] = ($ja ? $dimension->name : $dimension->id) . '=' . $formatter->format($item->value, $locale); $reasons[] = $presentation->reason($item, $locale); }
            fputcsv($stream, [sprintf('TC-%03d', $index + 1), $definition->contexts[$case->contextId]->label($locale->value), implode(' / ', array_unique($targets)), implode(' / ', array_unique($reasons)), $requests, $preconditions, $presentation->expectations($case->expectations, $locale), count($case->coverageItems)], escape: '');
        }
        rewind($stream); $csv = stream_get_contents($stream); fclose($stream); if ($csv === false) { throw new \RuntimeException('Cannot read generated CSV.'); } return $csv;
    }
}
