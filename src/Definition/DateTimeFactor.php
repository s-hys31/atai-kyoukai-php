<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class DateTimeFactor implements FactorDefinition
{
    /** @param list<DateTimeRange|Required|Nullable> $constraints */
    public function __construct(
        public string $id,
        public string $name,
        public FactorSource $source,
        public string $baseline,
        public array $constraints,
    ) {
        DateTimeRange::parse($baseline);
        if ($id === '' || $name === '' || $constraints === []) {
            throw new \InvalidArgumentException('DateTime factor requires id, name, and constraints.');
        }
    }
}
