<?php

declare(strict_types=1);

namespace AtaiKyoukai\Derivation\Constraint;

use AtaiKyoukai\Definition\MissingValue;
use AtaiKyoukai\Definition\Partition;

/** @internal */
final readonly class DerivedPoint
{
    /** @param int|string|bool|list<int|string|bool>|MissingValue|null $value */
    public function __construct(
        public string $position,
        public int|string|bool|array|MissingValue|null $value,
        public Partition $partition,
    ) {}
}
