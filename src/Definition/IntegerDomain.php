<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class IntegerDomain extends AbstractOrderedDomain
{
    private function __construct(private ?int $lower, private ?int $upper, public int $step = 1)
    {
        if ($step <= 0 || ($lower !== null && $upper !== null && ($lower > $upper || !$this->accepts($upper)))) {
            throw new \InvalidArgumentException('Integer domain bounds and step must be valid.');
        }
    }

    public static function all(int $step = 1): self { return new self(null, null, $step); }
    public static function from(int $minimum, int $step = 1): self { return new self($minimum, null, $step); }
    public static function to(int $maximum, int $step = 1): self { return new self(null, $maximum, $step); }
    public static function between(int $minimum, int $maximum, int $step = 1): self { return new self($minimum, $maximum, $step); }
    public function type(): string { return 'integer'; }
    protected function accepts(mixed $value): bool
    {
        if (!is_int($value)) { return false; }
        $anchor = $this->lower ?? $this->upper ?? 0;
        return $this->remainder($value) === $this->remainder($anchor);
    }
    public function compare(mixed $left, mixed $right): int { return $this->integer($left) <=> $this->integer($right); }
    public function predecessor(mixed $value): ?int { $value = $this->integer($value); if ($value < PHP_INT_MIN + $this->step) { return null; } $result = $value - $this->step; return $this->contains($result) ? $result : null; }
    public function successor(mixed $value): ?int { $value = $this->integer($value); if ($value > PHP_INT_MAX - $this->step) { return null; } $result = $value + $this->step; return $this->contains($result) ? $result : null; }
    public function minimum(): ?int { return $this->lower; }
    public function maximum(): ?int { return $this->upper; }
    public function canonical(mixed $value): string { return 'i:' . $this->integer($value); }
    private function integer(mixed $value): int { if (!is_int($value)) { throw new \InvalidArgumentException('Expected integer domain value.'); } return $value; }
    private function remainder(int $value): int { $remainder = $value % $this->step; return $remainder < 0 ? $remainder + $this->step : $remainder; }
}
