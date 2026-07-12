<?php

declare(strict_types=1);

namespace AtaiKyoukai\Export;

use AtaiKyoukai\Definition\Definition;
use AtaiKyoukai\Derivation\TestCaseBuilder;
use AtaiKyoukai\Export\Internal\TestCasePresentation;
use AtaiKyoukai\Export\Internal\MarkdownTableCell;

final class TestCaseListExporter
{
    /** @param list<\AtaiKyoukai\Derivation\CoverageItem> $items */
    public function export(Definition $definition, array $items, Locale $locale = Locale::Japanese): string
    {
        $cases = (new TestCaseBuilder())->build($definition, $items);
        $presentation = new TestCasePresentation();
        $ja = $locale === Locale::Japanese;
        $output = $ja
            ? "| ケースID | 前提 | 変更対象 | テスト理由 | リクエスト入力 | 事前状態 | 網羅項目数 |\n|---|---|---|---|---|---|---:|\n"
            : "| Case ID | Context | Changed factor | Reason | Request inputs | Preconditions | Coverage items |\n|---|---|---|---|---|---|---:|\n";

        foreach ($cases as $index => $case) {
            [$requests, $preconditions] = $presentation->splitInputs($definition, $case, $locale);
            $targets = [];
            $reasons = [];
            foreach ($case->coverageItems as $item) {
                $factor = $definition->factors[$item->factorId];
                $factorName = $ja ? $factor->name : $factor->id;
                $targets[] = $factorName . '=' . (new ValueFormatter())->format($item->value, $locale);
                $reasons[] = $presentation->reason($item->position, $locale);
            }
            $caseId = sprintf('TC-%03d', $index + 1);
            $context = $definition->contexts[$case->contextId]->label($locale->value);
            $cells = [
                $caseId,
                $context,
                implode(' / ', array_values(array_unique($targets))),
                implode(' / ', array_values(array_unique($reasons))),
                $requests,
                $preconditions,
                (string) count($case->coverageItems),
            ];
            $output .= '| ' . implode(' | ', array_map(MarkdownTableCell::escape(...), $cells)) . " |\n";
        }
        return $output;
    }

}
