<?php

declare(strict_types=1);

namespace AtaiKyoukai\Export;

use AtaiKyoukai\Definition\Definition;
use AtaiKyoukai\Derivation\CoverageItem;
use AtaiKyoukai\Derivation\CoverageItemOrder;
use AtaiKyoukai\Derivation\DerivationResult;
use AtaiKyoukai\Export\Internal\MarkdownTableCell;

final class CoverageMatrixExporter
{
    public function export(Definition $definition, DerivationResult $result, Locale $locale = Locale::Japanese): string
    {
        $ja = $locale === Locale::Japanese; $formatter = new ValueFormatter();
        $output = $ja
            ? "| 前提 | 分析軸 | 所属区分 | 技法 | 境界側 | 境界値 | 直前 | 境界上 | 直後 | Projection | Binding |\n|---|---|---|---|---|---|---|---|---|---|---|\n"
            : "| Context | Dimension | Partition | Technique | Boundary side | Boundary | Before | On | After | Projection | Binding |\n|---|---|---|---|---|---|---|---|---|---|---|\n";
        /** @var array<string, array{context: string, dimension: string, partition: string, technique: string, side: string, boundary: mixed, values: array<string, mixed>}> $rows */
        $rows = [];
        foreach ((new CoverageItemOrder())->sort($definition, $result->coverageItems) as $item) {
            $dimension = $definition->dimensions[$item->dimensionId];
            if ($item->origins === []) {
                $key = $item->contextId . ':' . $item->dimensionId . ':ep:' . $item->partitionId . ':' . $item->id;
                $rows[$key] = ['context' => $item->contextId, 'dimension' => $item->dimensionId, 'partition' => $item->partitionId, 'technique' => 'EP', 'side' => '—', 'boundary' => null, 'values' => ['on' => $item->value]];
                continue;
            }
            foreach ($item->origins as $origin) {
                $key = $item->contextId . ':' . $item->dimensionId . ':' . $origin->partitionId . ':' . $origin->side . ':' . $dimension->domain->canonical($origin->boundaryValue);
                $rows[$key] ??= ['context' => $item->contextId, 'dimension' => $item->dimensionId, 'partition' => $origin->partitionId, 'technique' => 'BVA', 'side' => $origin->side, 'boundary' => $origin->boundaryValue, 'values' => []];
                $rows[$key]['values'][$origin->relativePosition] = $item->value;
            }
        }
        foreach ($rows as $row) {
            $dimension = $definition->dimensions[$row['dimension']];
            $partition = array_values(array_filter($dimension->partitions, static fn ($candidate): bool => $candidate->id === $row['partition']))[0];
            $bindings = [];
            foreach ($dimension->projection->references() as $elementId) { $element = $definition->elements[$elementId]; $bindings[] = $element->binding->kind->value . ':' . $element->binding->locator; }
            $cells = [$definition->contexts[$row['context']]->label($locale->value), $ja ? $dimension->name : $dimension->id, $partition->labels[$locale->value] ?? $partition->id, $row['technique'], $row['side'], $row['boundary'] === null ? '—' : $formatter->format($row['boundary'], $locale), isset($row['values']['before']) ? $formatter->format($row['values']['before'], $locale) : '—', isset($row['values']['on']) ? $formatter->format($row['values']['on'], $locale) : '—', isset($row['values']['after']) ? $formatter->format($row['values']['after'], $locale) : '—', $dimension->projection->kind, implode(' / ', $bindings)];
            $output .= '| ' . implode(' | ', array_map(MarkdownTableCell::escape(...), $cells)) . " |\n";
        }
        if ($result->exclusions !== []) {
            $output .= $ja ? "\n| 除外Coverage ID | 前提 | 分析軸 | 値 | 違反制約 | 理由 |\n|---|---|---|---|---|---|\n" : "\n| Excluded Coverage ID | Context | Dimension | Value | Constraints | Reason |\n|---|---|---|---|---|---|\n";
            foreach ($result->exclusions as $excluded) {
                $constraintIds = array_values(array_unique(array_column($excluded->violations, 'constraintId')));
                $reasons = array_values(array_unique(array_column($excluded->violations, 'message')));
                $cells = [$excluded->id, $definition->contexts[$excluded->contextId]->label($locale->value), $ja ? $definition->dimensions[$excluded->dimensionId]->name : $excluded->dimensionId, $formatter->format($excluded->value, $locale), implode(' / ', $constraintIds), implode(' / ', $reasons)];
                $output .= '| ' . implode(' | ', array_map(MarkdownTableCell::escape(...), $cells)) . " |\n";
            }
        }
        return $output;
    }
}
