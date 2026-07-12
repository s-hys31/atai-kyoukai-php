<?php

declare(strict_types=1);

namespace AtaiKyoukai\Derivation\Constraint;

use AtaiKyoukai\Definition\BvaMode;
use AtaiKyoukai\Definition\DateRange;
use AtaiKyoukai\Definition\DateTimeRange;
use AtaiKyoukai\Definition\Partition;

/** @internal */
final class TemporalConstraintDeriver
{
    /** @return list<DerivedPoint> */
    public function dateRange(DateRange $range, BvaMode $mode): array
    {
        return $this->points($range->minimumDate, $range->maximumDate, new \DateInterval('P1D'), $mode, static fn (\DateTimeImmutable $date): string => $date->format('Y-m-d'), static fn (\DateTimeImmutable $value): bool => $range->contains($value));
    }

    /** @return list<DerivedPoint> */
    public function dateTimeRange(DateTimeRange $range, BvaMode $mode): array
    {
        return $this->points($range->minimumDateTime, $range->maximumDateTime, new \DateInterval('PT' . $range->precisionSeconds . 'S'), $mode, static fn (\DateTimeImmutable $date): string => DateTimeRange::canonical($date), static fn (\DateTimeImmutable $value): bool => $range->contains($value));
    }

    /**
     * @param callable(\DateTimeImmutable): string $format
     * @param callable(\DateTimeImmutable): bool $contains
     * @return list<DerivedPoint>
     */
    private function points(\DateTimeImmutable $minimum, \DateTimeImmutable $maximum, \DateInterval $step, BvaMode $mode, callable $format, callable $contains): array
    {
        /** @var list<array{string, \DateTimeImmutable}> $points */
        $points = $mode === BvaMode::ThreeValue
            ? [['lower:-1', $minimum->sub($step)], ['lower:0', $minimum], ['lower:+1', $minimum->add($step)], ['upper:-1', $maximum->sub($step)], ['upper:0', $maximum], ['upper:+1', $maximum->add($step)]]
            : [['lower:-1', $minimum->sub($step)], ['lower:0', $minimum], ['upper:0', $maximum], ['upper:+1', $maximum->add($step)]];
        return array_map(static fn (array $point): DerivedPoint => new DerivedPoint($point[0], $format($point[1]), $contains($point[1]) ? Partition::valid() : Partition::invalid()), $points);
    }
}
