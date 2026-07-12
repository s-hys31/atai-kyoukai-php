<?php

declare(strict_types=1);

namespace AtaiKyoukai\Derivation\Constraint;

use AtaiKyoukai\Definition\BvaMode;
use AtaiKyoukai\Definition\DecimalRange;
use AtaiKyoukai\Definition\IntegerRange;
use AtaiKyoukai\Definition\OrderedIntegerPartition;
use AtaiKyoukai\Definition\Partition;

/** @internal */
final class NumericConstraintDeriver
{
    /** @return list<DerivedPoint> */
    public function integerRange(IntegerRange $range, BvaMode $mode): array
    {
        $points = $this->boundaryValues($range->minimum, $range->maximum, $mode);
        $result = [];
        foreach ($points as [$position, $value]) {
            $valid = $value >= $range->minimum && $value <= $range->maximum;
            $result[] = new DerivedPoint($position, $value, $valid ? Partition::valid() : Partition::invalid());
        }
        return $result;
    }

    /** @return list<DerivedPoint> */
    public function orderedPartition(OrderedIntegerPartition $partition, BvaMode $mode): array
    {
        $values = $mode === BvaMode::ThreeValue
            ? [['boundary:-1', $partition->boundary - 1], ['boundary:0', $partition->boundary], ['boundary:+1', $partition->boundary + 1]]
            : [['boundary:-1', $partition->boundary - 1], ['boundary:0', $partition->boundary]];
        return array_map(static fn (array $point): DerivedPoint => new DerivedPoint(
            $point[0],
            $point[1],
            $point[1] < $partition->boundary ? $partition->lowerPartition : $partition->upperPartition,
        ), $values);
    }

    /** @return list<DerivedPoint> */
    public function decimalRange(DecimalRange $range, BvaMode $mode): array
    {
        $points = $mode === BvaMode::ThreeValue
            ? [['lower:-1', $range->minimum->minus($range->step)], ['lower:0', $range->minimum], ['lower:+1', $range->minimum->plus($range->step)], ['upper:-1', $range->maximum->minus($range->step)], ['upper:0', $range->maximum], ['upper:+1', $range->maximum->plus($range->step)]]
            : [['lower:-1', $range->minimum->minus($range->step)], ['lower:0', $range->minimum], ['upper:0', $range->maximum], ['upper:+1', $range->maximum->plus($range->step)]];
        $result = [];
        foreach ($points as [$position, $value]) {
            $result[] = new DerivedPoint($position, $value->value, $range->contains($value) ? Partition::valid() : Partition::invalid());
        }
        return $result;
    }

    /** @return list<array{string, int}> */
    private function boundaryValues(int $minimum, int $maximum, BvaMode $mode): array
    {
        return $mode === BvaMode::ThreeValue
            ? [['lower:-1', $minimum - 1], ['lower:0', $minimum], ['lower:+1', $minimum + 1], ['upper:-1', $maximum - 1], ['upper:0', $maximum], ['upper:+1', $maximum + 1]]
            : [['lower:-1', $minimum - 1], ['lower:0', $minimum], ['upper:0', $maximum], ['upper:+1', $maximum + 1]];
    }
}
