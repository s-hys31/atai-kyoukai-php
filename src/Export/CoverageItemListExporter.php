<?php

declare(strict_types=1);

namespace AtaiKyoukai\Export;

use AtaiKyoukai\Definition\Definition;
use AtaiKyoukai\Derivation\CoverageItem;
use AtaiKyoukai\Derivation\CoverageItemOrder;
use AtaiKyoukai\Derivation\DerivationResult;
use AtaiKyoukai\Export\Internal\MarkdownTableCell;
use AtaiKyoukai\Export\Internal\TestCasePresentation;

final class CoverageItemListExporter
{
    public function export(Definition $definition, DerivationResult $result, Locale $locale = Locale::Japanese): string
    {
        $items = (new CoverageItemOrder())->sort($definition, $result->coverageItems); $ja = $locale === Locale::Japanese; $presentation = new TestCasePresentation();
        $output = $ja
            ? "| Coverage ID | 前提 | 分析軸 | 技法 | 所属区分 | 値 | 根拠 | 期待結果 |\n|---|---|---|---|---|---|---|---|\n"
            : "| Coverage ID | Context | Dimension | Technique | Partition | Value | Origins | Expectations |\n|---|---|---|---|---|---|---|---|\n";
        foreach ($items as $item) {
            $dimension = $definition->dimensions[$item->dimensionId];
            $partition = array_values(array_filter($dimension->partitions, static fn ($candidate): bool => $candidate->id === $item->partitionId))[0];
            $partitionName = $partition->labels[$locale->value] ?? $partition->id;
            $cells = [$item->id, $definition->contexts[$item->contextId]->label($locale->value), $ja ? $dimension->name : $dimension->id, $item->technique->value, $partitionName, (new ValueFormatter())->format($item->value, $locale), $presentation->reason($item, $locale), $presentation->expectations($item->expectations, $locale)];
            $output .= '| ' . implode(' | ', array_map(MarkdownTableCell::escape(...), $cells)) . " |\n";
        }
        if ($result->exclusions !== []) {
            $output .= $ja ? "\n| 除外Coverage ID | 前提 | 分析軸 | 値 | 違反制約 | 理由 |\n|---|---|---|---|---|---|\n" : "\n| Excluded Coverage ID | Context | Dimension | Value | Constraints | Reason |\n|---|---|---|---|---|---|\n";
            foreach ($result->exclusions as $excluded) {
                $cells = [$excluded->id, $definition->contexts[$excluded->contextId]->label($locale->value), $ja ? $definition->dimensions[$excluded->dimensionId]->name : $excluded->dimensionId, (new ValueFormatter())->format($excluded->value, $locale), implode(' / ', array_values(array_unique(array_column($excluded->violations, 'constraintId')))), implode(' / ', array_values(array_unique(array_column($excluded->violations, 'message'))))];
                $output .= '| ' . implode(' | ', array_map(MarkdownTableCell::escape(...), $cells)) . " |\n";
            }
        }
        return $output;
    }
}
