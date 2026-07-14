<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class DecimalDomain extends AbstractOrderedDomain
{
    private Decimal $stepValue;
    private ?Decimal $lowerValue;
    private ?Decimal $upperValue;

    private function __construct(?string $minimum, ?string $maximum, public string $step, public int $scale)
    {
        $this->stepValue = new Decimal($step, $scale);
        $this->lowerValue = $minimum === null ? null : new Decimal($minimum, $scale);
        $this->upperValue = $maximum === null ? null : new Decimal($maximum, $scale);
        if ($this->stepValue->compare(new Decimal('0', $scale)) <= 0 || ($this->lowerValue !== null && $this->upperValue !== null && ($this->lowerValue->compare($this->upperValue) > 0 || !$this->upperValue->isAlignedWith($this->lowerValue, $this->stepValue)))) {
            throw new \InvalidArgumentException('Decimal domain bounds and step must be valid.');
        }
    }

    public static function all(int $scale, string $step): self { return new self(null, null, $step, $scale); }
    public static function from(string $minimum, int $scale, string $step): self { return new self($minimum, null, $step, $scale); }
    public static function to(string $maximum, int $scale, string $step): self { return new self(null, $maximum, $step, $scale); }
    public static function between(string $minimum, string $maximum, int $scale, string $step): self { return new self($minimum, $maximum, $step, $scale); }
    public function type(): string { return 'decimal'; }
    protected function accepts(mixed $value): bool { if (!is_string($value)) { return false; } try { return (new Decimal($value, $this->scale))->isAlignedWith($this->lowerValue ?? $this->upperValue ?? new Decimal('0', $this->scale), $this->stepValue); } catch (\InvalidArgumentException) { return false; } }
    public function compare(mixed $left, mixed $right): int { return $this->decimal($left)->compare($this->decimal($right)); }
    public function predecessor(mixed $value): ?string { $result = $this->decimal($value)->minus($this->stepValue)->value; return $this->contains($result) ? $result : null; }
    public function successor(mixed $value): ?string { $result = $this->decimal($value)->plus($this->stepValue)->value; return $this->contains($result) ? $result : null; }
    public function minimum(): ?string { return $this->lowerValue?->value; }
    public function maximum(): ?string { return $this->upperValue?->value; }
    public function canonical(mixed $value): string { return 'd:' . $this->decimal($value)->value; }
    private function decimal(mixed $value): Decimal { if (!is_string($value)) { throw new \InvalidArgumentException('Expected decimal string.'); } return new Decimal($value, $this->scale); }
}
