<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class Required implements Constraint
{
    public function __construct(
        public string $id,
        public bool $required = true,
    ) {
        if ($id === '') {
            throw new \InvalidArgumentException('Constraint id cannot be empty.');
        }
    }
}
