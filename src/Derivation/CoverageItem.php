<?php

declare(strict_types=1);

namespace AtaiKyoukai\Derivation;

use AtaiKyoukai\Definition\Partition;
use AtaiKyoukai\Definition\MissingValue;

final readonly class CoverageItem
{
    /**
     * @param int|string|bool|list<int|string|bool>|null|MissingValue $value
     * @param array<string, int|string|bool|list<int|string|bool>|null> $inputs
     */
    public function __construct(
        public string $id,
        public string $contextId,
        public string $factorId,
        public string $constraintId,
        public string $position,
        public int|string|bool|array|null|MissingValue $value,
        public Partition $partition,
        public CoverageTechnique $technique,
        public array $inputs,
    ) {}
}
