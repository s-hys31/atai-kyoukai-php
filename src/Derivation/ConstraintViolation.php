<?php

declare(strict_types=1);

namespace AtaiKyoukai\Derivation;

final readonly class ConstraintViolation
{
    /** @param list<int> $rowIndexes */
    public function __construct(
        public string $constraintId,
        public string $code,
        public string $elementId,
        public array $rowIndexes,
        public string $message,
    ) {}
}
