<?php

declare(strict_types=1);

namespace AtaiKyoukai\Export;

use AtaiKyoukai\Derivation\CoverageItem;
use AtaiKyoukai\Derivation\DerivationResult;
use AtaiKyoukai\Export\Internal\MarkdownTableCell;
use AtaiKyoukai\Internal\CanonicalValue;

final class CoverageDiffExporter
{
    /**
     */
    public function export(DerivationResult $beforeResult, DerivationResult $afterResult): string
    {
        $before = $beforeResult->coverageItems; $after = $afterResult->coverageItems;
        $old = []; $new = [];
        foreach ($before as $item) { $old[$item->id] = $item; }
        foreach ($after as $item) { $new[$item->id] = $item; }
        $ids = array_unique([...array_keys($old), ...array_keys($new)]); sort($ids);
        $output = "| Status | Coverage ID | Before | After |\n|---|---|---|---|\n";
        foreach ($ids as $id) {
            $beforeValue = isset($old[$id]) ? $this->summary($old[$id]) : '—'; $afterValue = isset($new[$id]) ? $this->summary($new[$id]) : '—';
            $status = !isset($old[$id]) ? 'added' : (!isset($new[$id]) ? 'removed' : ($beforeValue === $afterValue ? 'unchanged' : 'changed'));
            $output .= '| ' . implode(' | ', array_map(MarkdownTableCell::escape(...), [$status, $id, $beforeValue, $afterValue])) . " |\n";
        }
        $oldExcluded = []; $newExcluded = [];
        foreach ($beforeResult->exclusions as $item) { $oldExcluded[$item->id] = $item; }
        foreach ($afterResult->exclusions as $item) { $newExcluded[$item->id] = $item; }
        $excludedIds = array_unique([...array_keys($oldExcluded), ...array_keys($newExcluded)]); sort($excludedIds);
        foreach ($excludedIds as $id) {
            $beforeValue = isset($oldExcluded[$id]) ? CanonicalValue::encode(array_map(static fn ($violation): array => [$violation->constraintId, $violation->code, $violation->rowIndexes], $oldExcluded[$id]->violations)) : '—';
            $afterValue = isset($newExcluded[$id]) ? CanonicalValue::encode(array_map(static fn ($violation): array => [$violation->constraintId, $violation->code, $violation->rowIndexes], $newExcluded[$id]->violations)) : '—';
            $status = !isset($oldExcluded[$id]) ? 'excluded' : (!isset($newExcluded[$id]) ? 'became-feasible' : ($beforeValue === $afterValue ? 'excluded-unchanged' : 'exclusion-changed'));
            $output .= '| ' . implode(' | ', array_map(MarkdownTableCell::escape(...), [$status, $id, $beforeValue, $afterValue])) . " |\n";
        }
        return $output;
    }
    private function summary(CoverageItem $item): string
    {
        return CanonicalValue::encode([
            'expectations' => array_map(static fn ($expectation): array => ['expected' => $expectation->expected, 'id' => $expectation->id, 'matcher' => $expectation->matcher->value, 'observable' => [$expectation->observable->kind, $expectation->observable->locator]], $item->expectations),
            'fixture' => $item->fixture,
            'origins' => array_map(static fn ($origin): array => ['boundary' => $origin->boundaryValue, 'partition' => $origin->partitionId, 'position' => $origin->relativePosition, 'side' => $origin->side], $item->origins),
            'partition' => $item->partitionId,
            'technique' => $item->technique->value,
            'value' => $item->value,
        ]);
    }
}
