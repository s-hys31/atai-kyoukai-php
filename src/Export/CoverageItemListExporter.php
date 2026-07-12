<?php

declare(strict_types=1);

namespace AtaiKyoukai\Export;

use AtaiKyoukai\Definition\Definition;
use AtaiKyoukai\Derivation\CoverageItem;
use AtaiKyoukai\Export\Internal\MarkdownTableCell;

final class CoverageItemListExporter
{
    /** @param list<CoverageItem> $items */
    public function export(Definition $definition, array $items, Locale $locale = Locale::Japanese): string
    {
        $items = (new CoverageItemOrder())->sort($definition, $items);
        $ja = $locale === Locale::Japanese;
        $output = $ja
            ? "| Coverage ID | 前提 | 入力因子 | 制約 | 技法 | 位置 | 値 | 所属区分 |\n|---|---|---|---|---|---|---|---|\n"
            : "| Coverage ID | Context | Factor | Constraint | Technique | Position | Value | Partition |\n|---|---|---|---|---|---|---|---|\n";
        foreach ($items as $item) {
            $context = $definition->contexts[$item->contextId]->label($locale->value);
            $factor = $definition->factors[$item->factorId];
            $factorName = $ja ? $factor->name : $factor->id;
            $value = (new ValueFormatter())->format($item->value, $locale);
            $partition = $item->partition->label($locale->value);
            $cells = [$item->id, $context, $factorName, $item->constraintId, $item->technique->value, $item->position, $value, $partition];
            $output .= '| ' . implode(' | ', array_map(MarkdownTableCell::escape(...), $cells)) . " |\n";
        }
        return $output;
    }
}
