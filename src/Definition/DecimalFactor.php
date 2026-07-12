<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class DecimalFactor implements FactorDefinition
{
    /** @param list<DecimalRange|Required|Nullable> $constraints */
    public function __construct(
        public string $id,
        public string $name,
        public FactorSource $source,
        public string $baseline,
        public array $constraints,
    ) {
        if ($id === '' || $name === '' || $constraints === []) {
            throw new \InvalidArgumentException('Decimal factor requires id, name, and constraints.');
        }
    }
}
