<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class Predicate
{
    /** @param list<self> $children */
    private function __construct(
        public string $operator,
        public ?Operand $left = null,
        public ?Operand $right = null,
        public array $children = [],
    ) {}

    public static function equals(Operand $left, Operand $right): self { return new self('eq', $left, $right); }
    public static function notEquals(Operand $left, Operand $right): self { return new self('ne', $left, $right); }
    public static function lessThan(Operand $left, Operand $right): self { return new self('lt', $left, $right); }
    public static function lessThanOrEqual(Operand $left, Operand $right): self { return new self('lte', $left, $right); }
    public static function greaterThan(Operand $left, Operand $right): self { return new self('gt', $left, $right); }
    public static function greaterThanOrEqual(Operand $left, Operand $right): self { return new self('gte', $left, $right); }
    public static function all(self ...$predicates): self { return new self('and', children: array_values($predicates)); }
    public static function any(self ...$predicates): self { return new self('or', children: array_values($predicates)); }
    public static function not(self $predicate): self { return new self('not', children: [$predicate]); }

    /** @return list<string> */
    public function references(): array
    {
        $references = [...($this->left?->references() ?? []), ...($this->right?->references() ?? [])];
        foreach ($this->children as $child) { $references = [...$references, ...$child->references()]; }
        $references = array_values(array_unique($references));
        sort($references);
        return $references;
    }

    /**
     * @param array<mixed> $row
     * @param array<string, mixed> $fixture
     */
    public function matches(array $row, array $fixture): bool
    {
        return match ($this->operator) {
            'and' => array_all($this->children, static fn (self $child): bool => $child->matches($row, $fixture)),
            'or' => array_any($this->children, static fn (self $child): bool => $child->matches($row, $fixture)),
            'not' => !($this->children[0] ?? throw new \LogicException('Not predicate needs one child.'))->matches($row, $fixture),
            default => $this->compare($row, $fixture),
        };
    }

    /**
     * @param array<mixed> $row
     * @param array<string, mixed> $fixture
     */
    private function compare(array $row, array $fixture): bool
    {
        $left = $this->left?->resolve($row, $fixture);
        $right = $this->right?->resolve($row, $fixture);
        return match ($this->operator) {
            'eq' => $left === $right,
            'ne' => $left !== $right,
            'lt' => $left < $right,
            'lte' => $left <= $right,
            'gt' => $left > $right,
            'gte' => $left >= $right,
            default => throw new \LogicException("Unknown predicate operator: {$this->operator}"),
        };
    }
}
