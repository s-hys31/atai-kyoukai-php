<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class DateFactor implements FactorDefinition
{
    /** @param list<DateRange|Required|Nullable> $constraints */
    public function __construct(
        public string $id,
        public string $name,
        public FactorSource $source,
        public string $baseline,
        public array $constraints,
    ) {
        DateRange::parse($baseline);
        if ($id === '' || $name === '' || $constraints === []) {
            throw new \InvalidArgumentException('Date factor requires id, name, and constraints.');
        }
    }
}
