<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class IntegerFactor implements FactorDefinition
{
    /** @param list<Constraint> $constraints */
    public function __construct(
        public string $id,
        public string $name,
        public FactorSource $source,
        public int $baseline,
        public array $constraints,
    ) {
        if ($id === '' || $name === '') {
            throw new \InvalidArgumentException('Factor id and name cannot be empty.');
        }

        if ($constraints === []) {
            throw new \InvalidArgumentException('A factor requires at least one constraint.');
        }
    }
}
