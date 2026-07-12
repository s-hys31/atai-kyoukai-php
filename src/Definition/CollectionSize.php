<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class CollectionSize implements Constraint
{
    public function __construct(
        public string $id,
        public int $minimum,
        public int $maximum,
        public int|string $fillValue = 'item',
    ) {
        if ($id === '' || $minimum < 0 || $minimum > $maximum || $maximum === PHP_INT_MAX) {
            throw new \InvalidArgumentException('Collection size requires id and 0 <= minimum <= maximum.');
        }
    }
}
