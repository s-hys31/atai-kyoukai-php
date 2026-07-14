<?php

declare(strict_types=1);

namespace AtaiKyoukai\Derivation;

use AtaiKyoukai\Definition\Definition;
use AtaiKyoukai\Definition\EquivalencePartition;

/** @internal */
final class CoverageItemOrder
{
    /**
     * @param list<CoverageItem> $items
     * @return list<CoverageItem>
     */
    public function sort(Definition $definition, array $items): array
    {
        $contexts = array_flip(array_keys($definition->contexts));
        $dimensions = array_flip(array_keys($definition->dimensions));
        usort($items, static function (CoverageItem $left, CoverageItem $right) use ($definition, $contexts, $dimensions): int {
            $group = ($contexts[$left->contextId] <=> $contexts[$right->contextId])
                ?: ($dimensions[$left->dimensionId] <=> $dimensions[$right->dimensionId]);
            if ($group !== 0) { return $group; }
            $dimension = $definition->dimensions[$left->dimensionId];
            if ($dimension->domain->ordered()) { return $dimension->domain->compare($left->value, $right->value) ?: ($left->id <=> $right->id); }
            $partitionOrder = [];
            foreach ($dimension->partitions as $index => $partition) {
                if ($partition instanceof EquivalencePartition) { $partitionOrder[$partition->id] = $index; }
            }
            return (($partitionOrder[$left->partitionId] ?? PHP_INT_MAX) <=> ($partitionOrder[$right->partitionId] ?? PHP_INT_MAX)) ?: ($left->id <=> $right->id);
        });
        return $items;
    }
}
