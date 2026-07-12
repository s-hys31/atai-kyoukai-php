<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class UniqueItems implements Constraint
{
    /**
     * @param list<int|string|bool> $validExample
     * @param list<int|string|bool> $invalidExample
     */
    public function __construct(
        public string $id,
        public array $validExample,
        public array $invalidExample,
    ) {
        // Runtime guards for callers not checked by PHPStan.
        if ($id === ''
            || !array_is_list($validExample) // @phpstan-ignore function.alreadyNarrowedType
            || !array_is_list($invalidExample) // @phpstan-ignore function.alreadyNarrowedType
            || !$this->containsOnlyScalars($validExample) || !$this->containsOnlyScalars($invalidExample)
            || !$this->isUnique($validExample) || $this->isUnique($invalidExample)) {
            throw new \InvalidArgumentException('UniqueItems examples must represent unique and duplicate collections.');
        }
    }

    /** @param array<mixed> $values */
    private function containsOnlyScalars(array $values): bool
    {
        return array_all($values, static fn (mixed $value): bool => is_int($value) || is_string($value) || is_bool($value));
    }

    /** @param list<int|string|bool> $values */
    private function isUnique(array $values): bool
    {
        return count($values) === count(array_unique(array_map(static fn ($value): string => get_debug_type($value) . ':' . json_encode($value, JSON_THROW_ON_ERROR), $values)));
    }
}
