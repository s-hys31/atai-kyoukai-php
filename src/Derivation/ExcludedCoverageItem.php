<?php

declare(strict_types=1);

namespace AtaiKyoukai\Derivation;

final readonly class ExcludedCoverageItem
{
    /**
     * @param list<BoundaryOrigin> $origins
     * @param list<ConstraintViolation> $violations
     */
    public function __construct(
        public string $id,
        public string $contextId,
        public string $dimensionId,
        public string $partitionId,
        public CoverageTechnique $technique,
        public mixed $value,
        public array $origins,
        public array $violations,
    ) {}
}
