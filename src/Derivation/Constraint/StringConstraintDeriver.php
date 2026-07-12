<?php

declare(strict_types=1);

namespace AtaiKyoukai\Derivation\Constraint;

use AtaiKyoukai\Definition\BvaMode;
use AtaiKyoukai\Definition\Constraint;
use AtaiKyoukai\Definition\Partition;
use AtaiKyoukai\Definition\StringFactor;
use AtaiKyoukai\Definition\StringLength;
use AtaiKyoukai\Definition\StringPattern;

/** @internal */
final class StringConstraintDeriver
{
    /**
     * @param list<Constraint> $constraints
     * @return list<DerivedPoint>
     */
    public function length(StringLength $length, StringFactor $factor, array $constraints, string $baseline, BvaMode $mode): array
    {
        $lengths = $mode === BvaMode::ThreeValue
            ? [['lower:-1', $length->minimum - 1], ['lower:0', $length->minimum], ['lower:+1', $length->minimum + 1], ['upper:-1', $length->maximum - 1], ['upper:0', $length->maximum], ['upper:+1', $length->maximum + 1]]
            : [['lower:-1', $length->minimum - 1], ['lower:0', $length->minimum], ['upper:0', $length->maximum], ['upper:+1', $length->maximum + 1]];
        $result = [];
        foreach ($lengths as [$position, $targetLength]) {
            if ($targetLength < 0) {
                continue;
            }
            $value = $this->resize($baseline, $targetLength, $length->fillCharacter);
            foreach ($constraints as $otherConstraint) {
                if ($otherConstraint instanceof StringPattern && preg_match($otherConstraint->pattern, $value) !== 1) {
                    throw new \DomainException("Cannot generate {$factor->id} length {$targetLength} while satisfying pattern {$otherConstraint->id}.");
                }
            }
            $valid = $targetLength >= $length->minimum && $targetLength <= $length->maximum;
            $result[] = new DerivedPoint($position, $value, $valid ? Partition::valid() : Partition::invalid());
        }
        return $result;
    }

    /**
     * @param list<Constraint> $constraints
     * @return list<DerivedPoint>
     */
    public function pattern(StringPattern $pattern, StringFactor $factor, array $constraints): array
    {
        foreach ([$pattern->validExample, $pattern->invalidExample] as $example) {
            foreach ($constraints as $otherConstraint) {
                if ($otherConstraint instanceof StringLength) {
                    $length = StringLength::characters($example);
                    if ($length < $otherConstraint->minimum || $length > $otherConstraint->maximum) {
                        throw new \DomainException("Pattern example for {$pattern->id} must satisfy string length {$otherConstraint->id}.");
                    }
                }
            }
        }
        return [
            new DerivedPoint('ep:valid', $pattern->validExample, Partition::valid()),
            new DerivedPoint('ep:invalid', $pattern->invalidExample, Partition::invalid()),
        ];
    }

    private function resize(string $baseline, int $targetLength, string $fillCharacter): string
    {
        $characters = preg_split('//u', $baseline, -1, PREG_SPLIT_NO_EMPTY);
        if ($characters === false) {
            throw new \InvalidArgumentException('String baseline must be valid UTF-8.');
        }
        $characters = array_slice($characters, 0, $targetLength);
        while (count($characters) < $targetLength) {
            $characters[] = $fillCharacter;
        }
        return implode('', $characters);
    }
}
