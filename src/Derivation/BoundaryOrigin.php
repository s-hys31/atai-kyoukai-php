<?php

declare(strict_types=1);

namespace AtaiKyoukai\Derivation;

final readonly class BoundaryOrigin
{
    public function __construct(
        public string $partitionId,
        public string $side,
        public mixed $boundaryValue,
        public string $relativePosition,
    ) {}
}
