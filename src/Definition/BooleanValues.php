<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class BooleanValues implements Constraint
{
    public function __construct(public string $id)
    {
        if ($id === '') {
            throw new \InvalidArgumentException('Constraint id cannot be empty.');
        }
    }
}
