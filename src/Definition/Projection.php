<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class Projection
{
    private function __construct(
        public string $kind,
        public ?string $elementId = null,
        public ?self $left = null,
        public ?self $right = null,
        public mixed $constant = null,
        public ?Predicate $predicate = null,
        public ?string $pattern = null,
    ) {}

    public static function identity(string $elementId): self { return new self('identity', $elementId); }
    public static function length(string $elementId): self { return new self('length', $elementId); }
    public static function count(string $elementId): self { return new self('count', $elementId); }
    public static function filteredCount(string $elementId, Predicate $predicate): self { return new self('filtered-count', $elementId, predicate: $predicate); }
    public static function exists(string $elementId, Predicate $predicate): self { return new self('exists', $elementId, predicate: $predicate); }
    public static function unique(string $elementId): self { return new self('unique', $elementId); }
    public static function present(string $elementId): self { return new self('present', $elementId); }
    public static function nonNull(string $elementId): self { return new self('non-null', $elementId); }
    public static function matchesPattern(string $elementId, string $pattern): self
    {
        if (@preg_match($pattern, '') === false) { throw new \InvalidArgumentException('Projection pattern must be valid.'); }
        return new self('matches-pattern', $elementId, pattern: $pattern);
    }
    public static function reference(string $elementId): self { return new self('identity', $elementId); }
    public static function constant(int $value): self { return new self('constant', constant: $value); }
    public static function add(self $left, self $right): self { return new self('add', left: $left, right: $right); }
    public static function subtract(self $left, self $right): self { return new self('subtract', left: $left, right: $right); }

    /** @param array<string, mixed> $fixture */
    public function evaluate(array $fixture): mixed
    {
        return match ($this->kind) {
            'identity' => $fixture[$this->requiredElement()] ?? throw new \DomainException("Fixture is missing {$this->requiredElement()}"),
            'length' => $this->lengthOf($fixture[$this->requiredElement()] ?? null),
            'count' => count($this->list($fixture)),
            'filtered-count' => count(array_filter($this->list($fixture), fn (mixed $row): bool => $this->matchesRow($row, $fixture))),
            'exists' => array_any($this->list($fixture), fn (mixed $row): bool => $this->matchesRow($row, $fixture)),
            'unique' => $this->isUnique($this->list($fixture)),
            'present' => array_key_exists($this->requiredElement(), $fixture),
            'non-null' => array_key_exists($this->requiredElement(), $fixture) && $fixture[$this->requiredElement()] !== null,
            'matches-pattern' => preg_match($this->pattern ?? throw new \LogicException('Pattern projection requires a pattern.'), $this->stringValue($fixture)) === 1,
            'constant' => $this->constant,
            'add' => $this->integerResult($this->requiredLeft()->evaluate($fixture)) + $this->integerResult($this->requiredRight()->evaluate($fixture)),
            'subtract' => $this->integerResult($this->requiredLeft()->evaluate($fixture)) - $this->integerResult($this->requiredRight()->evaluate($fixture)),
            default => throw new \LogicException("Unknown projection kind: {$this->kind}"),
        };
    }

    /**
     * @param array<string, mixed> $fixture
     * @return array{int, int} coefficient and constant
     */
    public function linearForm(string $solveFor, array $fixture): array
    {
        if ($this->kind === 'identity') {
            return $this->requiredElement() === $solveFor
                ? [1, 0]
                : [0, $this->integerResult($this->evaluate($fixture))];
        }
        if ($this->kind === 'constant') {
            return [0, $this->integerResult($this->constant)];
        }
        if ($this->kind === 'add' || $this->kind === 'subtract') {
            [$leftCoefficient, $leftConstant] = $this->requiredLeft()->linearForm($solveFor, $fixture);
            [$rightCoefficient, $rightConstant] = $this->requiredRight()->linearForm($solveFor, $fixture);
            $sign = $this->kind === 'add' ? 1 : -1;
            return [$leftCoefficient + $sign * $rightCoefficient, $leftConstant + $sign * $rightConstant];
        }
        throw new \DomainException('Only reference, constant, addition, and subtraction are supported in a linear relation.');
    }

    /** @return list<string> */
    public function references(): array
    {
        $references = [];
        if ($this->elementId !== null) { $references[] = $this->elementId; }
        if ($this->left !== null) { $references = [...$references, ...$this->left->references()]; }
        if ($this->right !== null) { $references = [...$references, ...$this->right->references()]; }
        if ($this->predicate !== null) { $references = [...$references, ...$this->predicate->references()]; }
        $references = array_values(array_unique($references));
        sort($references);
        return $references;
    }

    private function requiredElement(): string { return $this->elementId ?? throw new \LogicException('Projection requires an element id.'); }
    private function requiredLeft(): self { return $this->left ?? throw new \LogicException('Projection requires a left operand.'); }
    private function requiredRight(): self { return $this->right ?? throw new \LogicException('Projection requires a right operand.'); }
    private function integerResult(mixed $value): int { if (!is_int($value)) { throw new \DomainException('Linear projection values must be integers.'); } return $value; }
    private function lengthOf(mixed $value): int { if (!is_string($value)) { throw new \DomainException('Length projection requires a string.'); } preg_match_all('/./us', $value, $matches); return count($matches[0]); }
    /** @param array<string, mixed> $fixture */
    private function stringValue(array $fixture): string { $value = $fixture[$this->requiredElement()] ?? null; if (!is_string($value)) { throw new \DomainException('Pattern projection requires a string.'); } return $value; }
    /**
     * @param array<string, mixed> $fixture
     * @return list<mixed>
     */
    private function list(array $fixture): array { $value = $fixture[$this->requiredElement()] ?? null; if (!is_array($value) || !array_is_list($value)) { throw new \DomainException('Collection projection requires a list.'); } return $value; }
    /** @param array<string, mixed> $fixture */
    private function matchesRow(mixed $row, array $fixture): bool { if (!is_array($row)) { throw new \DomainException('Filtered dataset rows must be records.'); } return ($this->predicate ?? throw new \LogicException('Filtered projection requires a predicate.'))->matches($row, $fixture); }
    /** @param list<mixed> $values */
    private function isUnique(array $values): bool { $encoded = array_map(static fn (mixed $value): string => json_encode($value, JSON_THROW_ON_ERROR), $values); return count($encoded) === count(array_unique($encoded)); }
}
