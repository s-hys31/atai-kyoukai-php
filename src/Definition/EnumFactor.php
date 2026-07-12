<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class EnumFactor implements FactorDefinition
{
    /** @param list<EnumValues|Required|Nullable> $constraints */
    public function __construct(
        public string $id,
        public string $name,
        public FactorSource $source,
        public int|string $baseline,
        public array $constraints,
    ) {
        if ($id === '' || $name === '' || $constraints === []) {
            throw new \InvalidArgumentException('Enum factor requires id, name, and constraints.');
        }
    }
}
