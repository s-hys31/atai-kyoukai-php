<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class OrderedPartition implements PartitionDefinition
{
    /** @param array<string, string> $labels */
    public function __construct(
        public string $id,
        public mixed $minimum,
        public mixed $maximum,
        public array $labels = [],
    ) {
        if ($id === '') { throw new \InvalidArgumentException('Partition id cannot be empty.'); }
    }
    /** @param array<string, string> $labels */
    public static function closed(string $id, mixed $minimum, mixed $maximum, array $labels = []): self { return new self($id, $minimum, $maximum, $labels); }
    /** @param array<string, string> $labels */
    public static function from(string $id, mixed $minimum, array $labels = []): self { return new self($id, $minimum, null, $labels); }
    /** @param array<string, string> $labels */
    public static function to(string $id, mixed $maximum, array $labels = []): self { return new self($id, null, $maximum, $labels); }
    /** @param array<string, string> $labels */
    public static function exactly(string $id, mixed $value, array $labels = []): self { return new self($id, $value, $value, $labels); }
    public function contains(Domain $domain, mixed $value): bool { return $domain->contains($value) && ($this->minimum === null || $domain->compare($value, $this->minimum) >= 0) && ($this->maximum === null || $domain->compare($value, $this->maximum) <= 0); }
}
