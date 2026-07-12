<?php

declare(strict_types=1);

namespace AtaiKyoukai\Derivation\Constraint;

use AtaiKyoukai\Definition\BooleanValues;
use AtaiKyoukai\Definition\BvaMode;
use AtaiKyoukai\Definition\CollectionSize;
use AtaiKyoukai\Definition\EnumValues;
use AtaiKyoukai\Definition\Partition;
use AtaiKyoukai\Definition\UniqueItems;

/** @internal */
final class FiniteConstraintDeriver
{
    /**
     * @param list<int|string|bool> $baseline
     * @return list<DerivedPoint>
     */
    public function collectionSize(CollectionSize $size, array $baseline, BvaMode $mode): array
    {
        $lengths = $mode === BvaMode::ThreeValue
            ? [['lower:-1', $size->minimum - 1], ['lower:0', $size->minimum], ['lower:+1', $size->minimum + 1], ['upper:-1', $size->maximum - 1], ['upper:0', $size->maximum], ['upper:+1', $size->maximum + 1]]
            : [['lower:-1', $size->minimum - 1], ['lower:0', $size->minimum], ['upper:0', $size->maximum], ['upper:+1', $size->maximum + 1]];
        $result = [];
        foreach ($lengths as [$position, $length]) {
            if ($length < 0) {
                continue;
            }
            $value = array_slice($baseline, 0, $length);
            while (count($value) < $length) {
                $value[] = is_int($size->fillValue) ? $size->fillValue + count($value) : $size->fillValue . count($value);
            }
            $valid = $length >= $size->minimum && $length <= $size->maximum;
            $result[] = new DerivedPoint($position, $value, $valid ? Partition::valid() : Partition::invalid());
        }
        return $result;
    }

    /** @return list<DerivedPoint> */
    public function uniqueItems(UniqueItems $unique): array
    {
        return [new DerivedPoint('ep:valid', $unique->validExample, Partition::valid()), new DerivedPoint('ep:invalid', $unique->invalidExample, Partition::invalid())];
    }

    /** @return list<DerivedPoint> */
    public function enumValues(EnumValues $enum): array
    {
        $points = [];
        foreach ($enum->allowedValues as $index => $value) {
            $points[] = new DerivedPoint('ep:valid:' . str_pad((string) $index, 3, '0', STR_PAD_LEFT), $value, Partition::valid());
        }
        $points[] = new DerivedPoint('ep:invalid', $enum->invalidExample, Partition::invalid());
        return $points;
    }

    /** @return list<DerivedPoint> */
    public function booleanValues(BooleanValues $boolean): array
    {
        return [new DerivedPoint('ep:valid:false', false, Partition::valid()), new DerivedPoint('ep:valid:true', true, Partition::valid())];
    }
}
