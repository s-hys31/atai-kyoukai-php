<?php

declare(strict_types=1);

namespace AtaiKyoukai\Export;

use AtaiKyoukai\Definition\Definition;
use AtaiKyoukai\Derivation\CoverageItem;

/** @internal */
final class CoverageItemOrder
{
    /**
     * @param list<CoverageItem> $items
     * @return list<CoverageItem>
     */
    public function sort(Definition $definition, array $items): array
    {
        $contextOrder = array_flip(array_keys($definition->contexts));
        $factorOrder = array_flip(array_keys($definition->factors));
        $positionOrder = array_flip([
            'lower:-1', 'lower:0', 'lower:+1',
            'upper:-1', 'upper:0', 'upper:+1',
            'boundary:-1', 'boundary:0', 'boundary:+1',
            'ep:valid', 'ep:invalid',
            'ep:present', 'ep:missing', 'ep:non-null', 'ep:null',
        ]);

        usort($items, static function (CoverageItem $a, CoverageItem $b) use ($contextOrder, $factorOrder, $positionOrder): int {
            return ($contextOrder[$a->contextId] <=> $contextOrder[$b->contextId])
                ?: ($factorOrder[$a->factorId] <=> $factorOrder[$b->factorId])
                ?: ($a->constraintId <=> $b->constraintId)
                ?: (($positionOrder[$a->position] ?? PHP_INT_MAX) <=> ($positionOrder[$b->position] ?? PHP_INT_MAX))
                ?: ($a->position <=> $b->position);
        });

        return $items;
    }
}
