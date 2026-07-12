<?php

declare(strict_types=1);

namespace AtaiKyoukai\Derivation;

use AtaiKyoukai\Definition\BooleanValues;
use AtaiKyoukai\Definition\CollectionFactor;
use AtaiKyoukai\Definition\CollectionSize;
use AtaiKyoukai\Definition\DateRange;
use AtaiKyoukai\Definition\DateTimeRange;
use AtaiKyoukai\Definition\DecimalRange;
use AtaiKyoukai\Definition\Definition;
use AtaiKyoukai\Definition\EnumValues;
use AtaiKyoukai\Definition\IntegerRange;
use AtaiKyoukai\Definition\MissingValue;
use AtaiKyoukai\Definition\Nullable;
use AtaiKyoukai\Definition\OrderedIntegerPartition;
use AtaiKyoukai\Definition\Required;
use AtaiKyoukai\Definition\StringFactor;
use AtaiKyoukai\Definition\StringLength;
use AtaiKyoukai\Definition\StringPattern;
use AtaiKyoukai\Definition\UniqueItems;
use AtaiKyoukai\Derivation\Constraint\DerivedPoint;
use AtaiKyoukai\Derivation\Constraint\FiniteConstraintDeriver;
use AtaiKyoukai\Derivation\Constraint\NumericConstraintDeriver;
use AtaiKyoukai\Derivation\Constraint\PresenceConstraintDeriver;
use AtaiKyoukai\Derivation\Constraint\StringConstraintDeriver;
use AtaiKyoukai\Derivation\Constraint\TemporalConstraintDeriver;
use AtaiKyoukai\Validation\DefinitionValidator;

final class DerivationEngine
{
    private readonly NumericConstraintDeriver $numeric;
    private readonly StringConstraintDeriver $string;
    private readonly PresenceConstraintDeriver $presence;
    private readonly TemporalConstraintDeriver $temporal;
    private readonly FiniteConstraintDeriver $finite;

    public function __construct(private readonly DefinitionValidator $validator = new DefinitionValidator())
    {
        $this->numeric = new NumericConstraintDeriver();
        $this->string = new StringConstraintDeriver();
        $this->presence = new PresenceConstraintDeriver();
        $this->temporal = new TemporalConstraintDeriver();
        $this->finite = new FiniteConstraintDeriver();
    }

    /** @return list<CoverageItem> */
    public function derive(Definition $definition): array
    {
        $diagnostics = $this->validator->validate($definition);
        if ($diagnostics !== []) {
            throw new \DomainException($diagnostics[0]->path . ': ' . $diagnostics[0]->message);
        }

        $items = [];
        foreach ($definition->contexts as $context) {
            $baselines = $definition->baselinesFor($context);
            foreach ($definition->factors as $factor) {
                $constraints = $context->constraintOverrides[$factor->id] ?? $factor->constraints;
                foreach ($constraints as $constraint) {
                    $points = match (true) {
                        $constraint instanceof IntegerRange => $this->numeric->integerRange($constraint, $definition->bvaMode),
                        $constraint instanceof OrderedIntegerPartition => $this->numeric->orderedPartition($constraint, $definition->bvaMode),
                        $constraint instanceof StringLength && $factor instanceof StringFactor => $this->string->length($constraint, $factor, $constraints, $this->stringBaseline($baselines[$factor->id]), $definition->bvaMode),
                        $constraint instanceof StringPattern && $factor instanceof StringFactor => $this->string->pattern($constraint, $factor, $constraints),
                        $constraint instanceof Required => $this->presence->required($constraint, $baselines[$factor->id]),
                        $constraint instanceof Nullable => $this->presence->nullable($constraint, $baselines[$factor->id]),
                        $constraint instanceof DecimalRange => $this->numeric->decimalRange($constraint, $definition->bvaMode),
                        $constraint instanceof DateRange => $this->temporal->dateRange($constraint, $definition->bvaMode),
                        $constraint instanceof DateTimeRange => $this->temporal->dateTimeRange($constraint, $definition->bvaMode),
                        $constraint instanceof CollectionSize && $factor instanceof CollectionFactor => $this->finite->collectionSize($constraint, $this->collectionBaseline($baselines[$factor->id]), $definition->bvaMode),
                        $constraint instanceof UniqueItems => $this->finite->uniqueItems($constraint),
                        $constraint instanceof EnumValues => $this->finite->enumValues($constraint),
                        $constraint instanceof BooleanValues => $this->finite->booleanValues($constraint),
                        default => throw new \LogicException('Unsupported constraint: ' . $constraint::class),
                    };
                    foreach ($points as $point) {
                        $items[] = $this->coverageItem($definition, $context->id, $factor->id, $constraint->id, $point, $baselines, $this->isEquivalencePartition($constraint));
                    }
                }
            }
        }
        usort($items, static fn (CoverageItem $a, CoverageItem $b): int => $a->id <=> $b->id);
        return $items;
    }

    /** @param array<string, int|string|bool|list<int|string|bool>> $baselines */
    private function coverageItem(Definition $definition, string $contextId, string $factorId, string $constraintId, DerivedPoint $point, array $baselines, bool $equivalencePartition): CoverageItem
    {
        $inputs = $baselines;
        if ($point->value instanceof MissingValue) {
            unset($inputs[$factorId]);
        } else {
            $inputs[$factorId] = $point->value;
        }
        ksort($inputs);
        return new CoverageItem(
            implode(':', [$definition->operation->id, $contextId, $factorId, $constraintId, $point->position]),
            $contextId,
            $factorId,
            $constraintId,
            $point->position,
            $point->value,
            $point->partition,
            $equivalencePartition ? CoverageTechnique::EquivalencePartitioning : CoverageTechnique::BoundaryValueAnalysis,
            $inputs,
        );
    }

    private function isEquivalencePartition(object $constraint): bool
    {
        return $constraint instanceof StringPattern || $constraint instanceof Required || $constraint instanceof Nullable
            || $constraint instanceof UniqueItems || $constraint instanceof EnumValues || $constraint instanceof BooleanValues;
    }

    /** @param int|string|bool|list<int|string|bool> $value */
    private function stringBaseline(int|string|bool|array $value): string
    {
        if (!is_string($value)) {
            throw new \DomainException('String factor baseline must be string.');
        }
        return $value;
    }

    /**
     * @param int|string|bool|list<int|string|bool> $value
     * @return list<int|string|bool>
     */
    private function collectionBaseline(int|string|bool|array $value): array
    {
        if (!is_array($value)) {
            throw new \DomainException('Collection factor baseline must be a list.');
        }
        return $value;
    }
}
