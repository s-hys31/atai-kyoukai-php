<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class EquivalencePartition implements PartitionDefinition
{
    /**
     * @param non-empty-list<Representative> $representatives
     * @param list<int|string|bool> $values
     * @param array<string, string> $labels
     */
    private function __construct(
        public string $id,
        public array $representatives,
        public array $values,
        public bool $remaining,
        public array $labels = [],
    ) {
        if ($id === '' || (!$remaining && $values === [])) {
            throw new \InvalidArgumentException('Equivalence partition needs an id, representatives, and values.');
        }
    }

    /**
     * @param non-empty-list<int|string|bool> $values
     * @param non-empty-list<Representative> $representatives
     * @param array<string, string> $labels
     */
    public static function values(string $id, array $values, array $representatives, array $labels = []): self
    {
        return new self($id, $representatives, $values, false, $labels);
    }

    /**
     * @param non-empty-list<Representative> $representatives
     * @param array<string, string> $labels
     */
    public static function remaining(string $id, array $representatives, array $labels = []): self
    {
        return new self($id, $representatives, [], true, $labels);
    }

    public function contains(mixed $value, bool $matchedEarlier): bool
    {
        return $this->remaining ? !$matchedEarlier : in_array($value, $this->values, true);
    }
}
