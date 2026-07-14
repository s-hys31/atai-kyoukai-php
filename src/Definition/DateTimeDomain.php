<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class DateTimeDomain extends AbstractOrderedDomain
{
    private function __construct(private ?string $lower, private ?string $upper, public int $stepSeconds = 1)
    {
        if ($stepSeconds <= 0 || ($lower !== null && $upper !== null && ($this->compare($lower, $upper) > 0 || !$this->accepts($upper)))) {
            throw new \InvalidArgumentException('Datetime domain bounds and step must be valid.');
        }
    }
    public static function all(int $stepSeconds = 1): self { return new self(null, null, $stepSeconds); }
    public static function from(string $minimum, int $stepSeconds = 1): self { return new self($minimum, null, $stepSeconds); }
    public static function to(string $maximum, int $stepSeconds = 1): self { return new self(null, $maximum, $stepSeconds); }
    public static function between(string $minimum, string $maximum, int $stepSeconds = 1): self { return new self($minimum, $maximum, $stepSeconds); }
    public function type(): string { return 'datetime'; }
    protected function accepts(mixed $value): bool
    {
        if (!is_string($value)) { return false; }
        try { $timestamp = self::parse($value)->getTimestamp(); $anchor = self::parse($this->lower ?? $this->upper ?? '1970-01-01T00:00:00Z')->getTimestamp(); }
        catch (\InvalidArgumentException) { return false; }
        $remainder = function (int $candidate): int { $value = $candidate % $this->stepSeconds; return $value < 0 ? $value + $this->stepSeconds : $value; };
        return $remainder($timestamp) === $remainder($anchor);
    }
    public function compare(mixed $left, mixed $right): int { return self::parse($this->string($left)) <=> self::parse($this->string($right)); }
    public function predecessor(mixed $value): ?string { $date = self::parse($this->string($value))->modify("-{$this->stepSeconds} seconds"); $result = self::format($date); return $this->contains($result) ? $result : null; }
    public function successor(mixed $value): ?string { $date = self::parse($this->string($value))->modify("+{$this->stepSeconds} seconds"); $result = self::format($date); return $this->contains($result) ? $result : null; }
    public function minimum(): ?string { return $this->lower; }
    public function maximum(): ?string { return $this->upper; }
    public function canonical(mixed $value): string { return 'datetime:' . self::format(self::parse($this->string($value))); }
    private function string(mixed $value): string { if (!is_string($value)) { throw new \InvalidArgumentException('Expected datetime string.'); } return $value; }
    private static function parse(string $value): \DateTimeImmutable
    {
        $utc = str_ends_with($value, 'Z');
        $date = \DateTimeImmutable::createFromFormat($utc ? '!Y-m-d\TH:i:s\Z' : '!Y-m-d\TH:i:sP', $value, $utc ? new \DateTimeZone('UTC') : null);
        $errors = \DateTimeImmutable::getLastErrors();
        if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) { throw new \InvalidArgumentException("Invalid ISO datetime with seconds and UTC offset: {$value}"); }
        return $date;
    }
    private static function format(\DateTimeImmutable $value): string { return $value->format('Y-m-d\TH:i:sP'); }
}
