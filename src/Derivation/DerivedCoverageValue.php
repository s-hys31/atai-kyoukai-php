<?php

declare(strict_types=1);

namespace AtaiKyoukai\Derivation;

/** @internal */
final readonly class DerivedCoverageValue
{
    /** @param list<BoundaryOrigin> $origins */
    public function __construct(
        public mixed $value,
        public string $partitionId,
        public ?string $representativeId,
        public array $origins = [],
    ) {}
}
