<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class Decimal
{
    private int $units;
    public string $value;

    public function __construct(string $value, public int $scale)
    {
        if ($scale < 0 || $scale > 12) {
            throw new \InvalidArgumentException('Decimal scale must be between 0 and 12.');
        }
        if (!preg_match('/^-?\d+(?:\.\d+)?$/', $value)) {
            throw new \InvalidArgumentException("Invalid decimal: {$value}");
        }
        $negative = str_starts_with($value, '-');
        $unsigned = ltrim($value, '-');
        [$whole, $fraction] = array_pad(explode('.', $unsigned, 2), 2, '');
        if (strlen($fraction) > $scale && trim(substr($fraction, $scale), '0') !== '') {
            throw new \InvalidArgumentException('Decimal has more precision than its scale.');
        }
        $fraction = str_pad(substr($fraction, 0, $scale), $scale, '0');
        $unitDigits = ltrim($whole . $fraction, '0');
        $unitDigits = $unitDigits === '' ? '0' : $unitDigits;
        $limit = (string) PHP_INT_MAX;
        if (strlen($unitDigits) > strlen($limit) || (strlen($unitDigits) === strlen($limit) && strcmp($unitDigits, $limit) > 0)) {
            throw new \InvalidArgumentException('Decimal exceeds the exact integer range supported by this platform.');
        }
        $this->units = $negative ? -(int) $unitDigits : (int) $unitDigits;
        $this->value = $this->format($this->units);
    }

    public function plus(self $other): self
    {
        $this->assertSameScale($other);
        return self::fromUnits($this->addUnits($other->units), $this->scale);
    }

    public function minus(self $other): self
    {
        $this->assertSameScale($other);
        return self::fromUnits($this->addUnits(-$other->units), $this->scale);
    }

    public function compare(self $other): int
    {
        $this->assertSameScale($other);
        return $this->units <=> $other->units;
    }

    public function isAlignedWith(self $anchor, self $step): bool
    {
        $this->assertSameScale($anchor); $this->assertSameScale($step);
        $stepUnits = $step->units;
        if ($stepUnits <= 0) { throw new \InvalidArgumentException('Alignment step must be positive.'); }
        $remainder = static function (int $units) use ($stepUnits): int { $value = $units % $stepUnits; return $value < 0 ? $value + $stepUnits : $value; };
        return $remainder($this->units) === $remainder($anchor->units);
    }

    private static function fromUnits(int $units, int $scale): self
    {
        $factor = 10 ** $scale;
        $negative = $units < 0 ? '-' : '';
        $absolute = abs($units);
        $whole = intdiv($absolute, $factor);
        $fraction = $scale === 0 ? '' : '.' . str_pad((string) ($absolute % $factor), $scale, '0', STR_PAD_LEFT);
        return new self($negative . $whole . $fraction, $scale);
    }

    private function format(int $units): string
    {
        return self::fromUnitsWithoutConstruction($units, $this->scale);
    }

    private static function fromUnitsWithoutConstruction(int $units, int $scale): string
    {
        $factor = 10 ** $scale;
        $negative = $units < 0 ? '-' : '';
        $absolute = abs($units);
        $whole = intdiv($absolute, $factor);
        if ($scale === 0) {
            return $negative . $whole;
        }
        return $negative . $whole . '.' . str_pad((string) ($absolute % $factor), $scale, '0', STR_PAD_LEFT);
    }

    private function assertSameScale(self $other): void
    {
        if ($this->scale !== $other->scale) {
            throw new \InvalidArgumentException('Decimal scales must match.');
        }
    }

    private function addUnits(int $other): int
    {
        $minimum = -PHP_INT_MAX;
        if (($other > 0 && $this->units > PHP_INT_MAX - $other)
            || ($other < 0 && $this->units < $minimum - $other)) {
            throw new \OverflowException('Decimal arithmetic exceeds the exact integer range supported by this platform.');
        }
        return $this->units + $other;
    }
}
