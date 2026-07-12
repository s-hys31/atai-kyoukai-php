<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class EnumValues implements Constraint
{
    /** @param list<int|string> $allowedValues */
    public function __construct(
        public string $id,
        public array $allowedValues,
        public int|string $invalidExample,
    ) {
        if ($id === '' || $allowedValues === []
            || !array_is_list($allowedValues) // @phpstan-ignore function.alreadyNarrowedType
            || !$this->isUnique($allowedValues)
            || in_array($invalidExample, $allowedValues, true)) {
            throw new \InvalidArgumentException('Enum values require allowed values and an invalid example outside them.');
        }
    }

    /** @param list<int|string> $values */
    private function isUnique(array $values): bool
    {
        $encoded = array_map(static fn (int|string $value): string => get_debug_type($value) . ':' . $value, $values);
        return count($encoded) === count(array_unique($encoded));
    }
}
