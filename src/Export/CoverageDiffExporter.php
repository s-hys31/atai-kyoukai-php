<?php

declare(strict_types=1);

namespace AtaiKyoukai\Export;

use AtaiKyoukai\Definition\MissingValue;
use AtaiKyoukai\Derivation\CoverageItem;
use AtaiKyoukai\Export\Internal\MarkdownTableCell;

final class CoverageDiffExporter
{
    /**
     * @param list<CoverageItem> $before
     * @param list<CoverageItem> $after
     */
    public function export(array $before, array $after): string
    {
        $old = [];
        $new = [];
        foreach ($before as $item) {
            $old[$item->id] = $item;
        }
        foreach ($after as $item) {
            $new[$item->id] = $item;
        }
        $ids = array_unique([...array_keys($old), ...array_keys($new)]);
        sort($ids);
        $output = "| Status | Coverage ID | Before | After |\n|---|---|---|---|\n";
        foreach ($ids as $id) {
            $beforeItem = $old[$id] ?? null;
            $afterItem = $new[$id] ?? null;
            $beforeValue = $beforeItem === null ? '—' : $this->summary($beforeItem);
            $afterValue = $afterItem === null ? '—' : $this->summary($afterItem);
            $status = $beforeItem === null ? 'added' : ($afterItem === null ? 'removed' : ($beforeValue === $afterValue ? 'unchanged' : 'changed'));
            $output .= '| ' . implode(' | ', array_map(MarkdownTableCell::escape(...), [$status, $id, $beforeValue, $afterValue])) . " |\n";
        }
        return $output;
    }

    private function summary(CoverageItem $item): string
    {
        return json_encode([
            'inputs' => $item->inputs,
            'partition' => $item->partition->id,
            'technique' => $item->technique->value,
            'value' => $item->value instanceof MissingValue ? ['kind' => 'missing'] : $item->value,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
