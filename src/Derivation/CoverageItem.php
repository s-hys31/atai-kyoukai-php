<?php

declare(strict_types=1);

namespace AtaiKyoukai\Derivation;

use AtaiKyoukai\Definition\Expectation;

final readonly class CoverageItem
{
    /**
     * @param list<BoundaryOrigin> $origins
     * @param array<string, mixed> $fixture
     * @param list<Expectation> $expectations
     */
    public function __construct(
        public string $id,
        public string $contextId,
        public string $dimensionId,
        public string $partitionId,
        public CoverageTechnique $technique,
        public mixed $value,
        public array $origins,
        public array $fixture,
        public array $expectations = [],
    ) {}
}
