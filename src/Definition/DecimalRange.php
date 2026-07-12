<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class DecimalRange implements Constraint
{
    public function __construct(
        public string $id,
        public Decimal $minimum,
        public Decimal $maximum,
        public Decimal $step,
        public bool $exclusiveMinimum = false,
        public bool $exclusiveMaximum = false,
    ) {
        if ($id === '' || $minimum->compare($maximum) > 0) {
            throw new \InvalidArgumentException('Decimal range id and order must be valid.');
        }
        if ($step->compare(new Decimal('0', $step->scale)) <= 0) {
            throw new \InvalidArgumentException('Decimal step must be greater than zero.');
        }
        $minimum->compare($step);
        $maximum->compare($step);
        try {
            $minimum->minus($step);
            $maximum->plus($step);
        } catch (\OverflowException) {
            throw new \InvalidArgumentException('Decimal range must leave room for one step outside both boundaries.');
        }
    }

    public function contains(Decimal $value): bool
    {
        $lower = $value->compare($this->minimum);
        $upper = $value->compare($this->maximum);
        return ($this->exclusiveMinimum ? $lower > 0 : $lower >= 0)
            && ($this->exclusiveMaximum ? $upper < 0 : $upper <= 0);
    }
}
