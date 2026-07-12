<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class IntegerRange implements Constraint
{
    public function __construct(
        public string $id,
        public int $minimum,
        public int $maximum,
    ) {
        if ($id === '') {
            throw new \InvalidArgumentException('Constraint id cannot be empty.');
        }

        if ($minimum > $maximum || $minimum === PHP_INT_MIN || $maximum === PHP_INT_MAX) {
            throw new \InvalidArgumentException('Integer range must be ordered and leave room for values immediately outside both boundaries.');
        }
    }
}
