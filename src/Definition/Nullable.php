<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class Nullable implements Constraint
{
    public function __construct(
        public string $id,
        public bool $allowed = false,
    ) {
        if ($id === '') {
            throw new \InvalidArgumentException('Constraint id cannot be empty.');
        }
    }
}
