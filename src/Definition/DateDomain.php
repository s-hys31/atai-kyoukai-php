<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class DateDomain extends AbstractOrderedDomain
{
    private function __construct(private ?string $lower, private ?string $upper, public int $stepDays = 1)
    {
        if ($stepDays <= 0 || ($lower !== null && $upper !== null && ($this->compare($lower, $upper) > 0 || !$this->accepts($upper)))) {
            throw new \InvalidArgumentException('Date domain bounds and step must be valid.');
        }
    }
    public static function all(int $stepDays = 1): self { return new self(null, null, $stepDays); }
    public static function from(string $minimum, int $stepDays = 1): self { return new self($minimum, null, $stepDays); }
    public static function to(string $maximum, int $stepDays = 1): self { return new self(null, $maximum, $stepDays); }
    public static function between(string $minimum, string $maximum, int $stepDays = 1): self { return new self($minimum, $maximum, $stepDays); }
    public function type(): string { return 'date'; }
    protected function accepts(mixed $value): bool
    {
        if (!is_string($value)) { return false; }
        try { $date = self::parse($value); $anchor = self::parse($this->lower ?? $this->upper ?? '1970-01-01'); }
        catch (\InvalidArgumentException) { return false; }
        return ((int) $anchor->diff($date)->format('%r%a')) % $this->stepDays === 0;
    }
    public function compare(mixed $left, mixed $right): int { return self::parse($this->string($left)) <=> self::parse($this->string($right)); }
    public function predecessor(mixed $value): ?string { $result = self::parse($this->string($value))->modify("-{$this->stepDays} days")->format('Y-m-d'); return $this->contains($result) ? $result : null; }
    public function successor(mixed $value): ?string { $result = self::parse($this->string($value))->modify("+{$this->stepDays} days")->format('Y-m-d'); return $this->contains($result) ? $result : null; }
    public function minimum(): ?string { return $this->lower; }
    public function maximum(): ?string { return $this->upper; }
    public function canonical(mixed $value): string { return 'date:' . self::parse($this->string($value))->format('Y-m-d'); }
    private function string(mixed $value): string { if (!is_string($value)) { throw new \InvalidArgumentException('Expected date string.'); } return $value; }
    private static function parse(string $value): \DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value, new \DateTimeZone('UTC'));
        $errors = \DateTimeImmutable::getLastErrors();
        if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) || $date->format('Y-m-d') !== $value) { throw new \InvalidArgumentException("Invalid ISO date: {$value}"); }
        return $date;
    }
}
