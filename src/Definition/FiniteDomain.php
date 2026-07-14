<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class FiniteDomain implements Domain
{
    /** @param non-empty-list<int|string|bool> $values */
    public function __construct(public array $values)
    {
        if (count($values) !== count(array_unique(array_map(self::key(...), $values)))) {
            throw new \InvalidArgumentException('Finite domain requires unique values.');
        }
    }
    public function type(): string { return 'finite'; }
    public function ordered(): bool { return false; }
    public function contains(mixed $value): bool { return is_int($value) || is_string($value) || is_bool($value) ? in_array($value, $this->values, true) : false; }
    public function compare(mixed $left, mixed $right): int { throw new \LogicException('Finite domain is unordered.'); }
    public function predecessor(mixed $value): mixed { throw new \LogicException('Finite domain is unordered.'); }
    public function successor(mixed $value): mixed { throw new \LogicException('Finite domain is unordered.'); }
    public function minimum(): mixed { return null; }
    public function maximum(): mixed { return null; }
    public function canonical(mixed $value): string { if (!is_int($value) && !is_string($value) && !is_bool($value) || !$this->contains($value)) { throw new \InvalidArgumentException('Value is outside finite domain.'); } return self::key($value); }
    private static function key(int|string|bool $value): string { return match (true) { is_int($value) => 'i:' . $value, is_bool($value) => 'b:' . ($value ? '1' : '0'), default => 's:' . $value }; }
}
