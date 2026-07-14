<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

abstract readonly class AbstractOrderedDomain implements Domain
{
    public function ordered(): bool { return true; }

    public function contains(mixed $value): bool
    {
        if (!$this->accepts($value)) {
            return false;
        }
        $minimum = $this->minimum();
        $maximum = $this->maximum();
        return ($minimum === null || $this->compare($value, $minimum) >= 0)
            && ($maximum === null || $this->compare($value, $maximum) <= 0);
    }

    abstract protected function accepts(mixed $value): bool;
}
