<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class CollectionFactor implements FactorDefinition
{
    /**
     * @param list<int|string|bool> $baseline
     * @param list<CollectionSize|UniqueItems|Required|Nullable> $constraints
     */
    public function __construct(
        public string $id,
        public string $name,
        public FactorSource $source,
        public array $baseline,
        public array $constraints,
    ) {
        // Runtime guard for callers not checked by PHPStan.
        if ($id === '' || $name === '' || $constraints === []
            || !array_is_list($baseline) // @phpstan-ignore function.alreadyNarrowedType
            || !$this->containsOnlyScalars($baseline)) {
            throw new \InvalidArgumentException('Collection factor requires id, name, and constraints.');
        }
    }

    /** @param array<mixed> $values */
    private function containsOnlyScalars(array $values): bool
    {
        return array_all($values, static fn (mixed $value): bool => is_int($value) || is_string($value) || is_bool($value));
    }
}
