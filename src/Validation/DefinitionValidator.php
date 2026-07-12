<?php

declare(strict_types=1);

namespace AtaiKyoukai\Validation;

use AtaiKyoukai\Definition\BooleanFactor;
use AtaiKyoukai\Definition\BooleanValues;
use AtaiKyoukai\Definition\CollectionFactor;
use AtaiKyoukai\Definition\CollectionSize;
use AtaiKyoukai\Definition\Constraint;
use AtaiKyoukai\Definition\DateFactor;
use AtaiKyoukai\Definition\DateRange;
use AtaiKyoukai\Definition\DateTimeFactor;
use AtaiKyoukai\Definition\DateTimeRange;
use AtaiKyoukai\Definition\Decimal;
use AtaiKyoukai\Definition\DecimalFactor;
use AtaiKyoukai\Definition\DecimalRange;
use AtaiKyoukai\Definition\Definition;
use AtaiKyoukai\Definition\EnumFactor;
use AtaiKyoukai\Definition\EnumValues;
use AtaiKyoukai\Definition\FactorDefinition;
use AtaiKyoukai\Definition\IntegerFactor;
use AtaiKyoukai\Definition\IntegerRange;
use AtaiKyoukai\Definition\Nullable;
use AtaiKyoukai\Definition\OrderedIntegerPartition;
use AtaiKyoukai\Definition\Required;
use AtaiKyoukai\Definition\StringFactor;
use AtaiKyoukai\Definition\StringLength;
use AtaiKyoukai\Definition\StringPattern;
use AtaiKyoukai\Definition\UniqueItems;

final class DefinitionValidator
{
    private const ID_PATTERN = '/^[A-Za-z0-9][A-Za-z0-9._-]*$/D';

    /** @return list<Diagnostic> */
    public function validate(Definition $definition): array
    {
        /** @var list<Diagnostic> $diagnostics */
        $diagnostics = [];
        $this->validateId($definition->operation->id, 'operation.id', $diagnostics);

        if ($definition->factors === []) {
            $diagnostics[] = new Diagnostic('factor.missing', 'factors', 'At least one factor is required.');
        }
        if ($definition->contexts === []) {
            $diagnostics[] = new Diagnostic('context.missing', 'contexts', 'At least one context is required.');
        }

        foreach ($definition->factors as $factor) {
            $factorPath = "factors.{$factor->id}";
            $this->validateId($factor->id, $factorPath . '.id', $diagnostics);
            $this->validateConstraints($factor, $factor->constraints, $factorPath . '.constraints', $diagnostics);
            $this->validateBaseline($factor, $factor->baseline, $factor->constraints, $factorPath . '.baseline', $diagnostics);
        }

        foreach ($definition->contexts as $context) {
            $contextPath = "contexts.{$context->id}";
            $this->validateId($context->id, $contextPath . '.id', $diagnostics);

            foreach (array_keys($context->baselines) as $factorId) {
                if (!isset($definition->factors[$factorId])) {
                    $diagnostics[] = new Diagnostic('baseline.factor_unknown', "{$contextPath}.baselines.{$factorId}", 'Baseline override refers to an unknown factor.');
                }
            }
            foreach ($context->constraintOverrides as $factorId => $constraints) {
                if (!isset($definition->factors[$factorId])) {
                    $diagnostics[] = new Diagnostic('constraint.factor_unknown', "{$contextPath}.constraintOverrides.{$factorId}", 'Constraint override refers to an unknown factor.');
                    continue;
                }
                $this->validateConstraints($definition->factors[$factorId], $constraints, "{$contextPath}.constraintOverrides.{$factorId}", $diagnostics);
            }

            $baselines = $definition->baselinesFor($context);
            foreach ($definition->factors as $factor) {
                if (!array_key_exists($factor->id, $context->baselines) && !array_key_exists($factor->id, $context->constraintOverrides)) {
                    continue;
                }
                $baseline = $baselines[$factor->id];
                $path = "{$contextPath}.baselines.{$factor->id}";
                $constraints = $context->constraintOverrides[$factor->id] ?? $factor->constraints;
                $this->validateBaseline($factor, $baseline, $constraints, $path, $diagnostics);
            }
        }

        return $diagnostics;
    }

    /**
     * @param list<Constraint> $constraints
     * @param list<Diagnostic> $diagnostics
     */
    private function validateConstraints(FactorDefinition $factor, array $constraints, string $path, array &$diagnostics): void
    {
        if ($constraints === []) {
            $diagnostics[] = new Diagnostic('constraint.missing', $path, 'At least one constraint is required.');
            return;
        }
        $ids = [];
        foreach ($constraints as $index => $constraint) {
            $constraintPath = "{$path}.{$index}";
            $this->validateId($constraint->id, $constraintPath . '.id', $diagnostics);
            if (isset($ids[$constraint->id])) {
                $diagnostics[] = new Diagnostic('constraint.duplicate', $constraintPath . '.id', "Duplicate constraint id: {$constraint->id}");
            }
            $ids[$constraint->id] = true;
            if (!$this->supports($factor, $constraint)) {
                $diagnostics[] = new Diagnostic('constraint.type', $constraintPath, 'Constraint is not supported by this factor type.');
            }
            if ($constraint instanceof OrderedIntegerPartition) {
                $this->validateId($constraint->lowerPartition->id, $constraintPath . '.lowerPartition.id', $diagnostics);
                $this->validateId($constraint->upperPartition->id, $constraintPath . '.upperPartition.id', $diagnostics);
            }
        }
    }

    private function supports(FactorDefinition $factor, Constraint $constraint): bool
    {
        if ($constraint instanceof Required || $constraint instanceof Nullable) {
            return true;
        }
        return match (true) {
            $factor instanceof IntegerFactor => $constraint instanceof IntegerRange || $constraint instanceof OrderedIntegerPartition,
            $factor instanceof StringFactor => $constraint instanceof StringLength || $constraint instanceof StringPattern,
            $factor instanceof DecimalFactor => $constraint instanceof DecimalRange,
            $factor instanceof DateFactor => $constraint instanceof DateRange,
            $factor instanceof DateTimeFactor => $constraint instanceof DateTimeRange,
            $factor instanceof CollectionFactor => $constraint instanceof CollectionSize || $constraint instanceof UniqueItems,
            $factor instanceof EnumFactor => $constraint instanceof EnumValues,
            $factor instanceof BooleanFactor => $constraint instanceof BooleanValues,
            default => false,
        };
    }

    /**
     * @param int|string|bool|list<int|string|bool> $baseline
     * @param list<Constraint> $constraints
     * @param list<Diagnostic> $diagnostics
     */
    private function validateBaseline(FactorDefinition $factor, int|string|bool|array $baseline, array $constraints, string $path, array &$diagnostics): void
    {
        $typeValid = match (true) {
            $factor instanceof IntegerFactor => is_int($baseline),
            $factor instanceof StringFactor, $factor instanceof DecimalFactor, $factor instanceof DateFactor, $factor instanceof DateTimeFactor => is_string($baseline),
            // array_is_list is a runtime guard for context data not checked by PHPStan.
            $factor instanceof CollectionFactor => is_array($baseline)
                && array_is_list($baseline) // @phpstan-ignore function.alreadyNarrowedType
                && $this->containsOnlyScalars($baseline),
            $factor instanceof EnumFactor => is_int($baseline) || is_string($baseline),
            $factor instanceof BooleanFactor => is_bool($baseline),
            default => false,
        };
        if (!$typeValid) {
            $diagnostics[] = new Diagnostic('baseline.type', $path, 'Baseline type must match the factor type.');
            return;
        }

        foreach ($constraints as $constraint) {
            try {
                $valid = match (true) {
                    $constraint instanceof IntegerRange && is_int($baseline) => $baseline >= $constraint->minimum && $baseline <= $constraint->maximum,
                    $constraint instanceof StringLength && is_string($baseline) => ($length = StringLength::characters($baseline)) >= $constraint->minimum && $length <= $constraint->maximum,
                    $constraint instanceof StringPattern && is_string($baseline) => preg_match($constraint->pattern, $baseline) === 1,
                    $constraint instanceof DecimalRange && is_string($baseline) => $constraint->contains(new Decimal($baseline, $constraint->step->scale)),
                    $constraint instanceof DateRange && is_string($baseline) => $constraint->contains(DateRange::parse($baseline)),
                    $constraint instanceof DateTimeRange && is_string($baseline) => $constraint->contains(DateTimeRange::parse($baseline)),
                    $constraint instanceof CollectionSize && is_array($baseline) => count($baseline) >= $constraint->minimum && count($baseline) <= $constraint->maximum,
                    $constraint instanceof UniqueItems && is_array($baseline) => $this->isUnique($baseline),
                    $constraint instanceof EnumValues => in_array($baseline, $constraint->allowedValues, true),
                    default => true,
                };
            } catch (\InvalidArgumentException) {
                $valid = false;
            }
            if (!$valid) {
                $diagnostics[] = new Diagnostic('baseline.invalid', $path, "Baseline must satisfy constraint {$constraint->id}.");
            }
        }
    }

    /** @param list<Diagnostic> $diagnostics */
    private function validateId(string $id, string $path, array &$diagnostics): void
    {
        if (preg_match(self::ID_PATTERN, $id) !== 1) {
            $diagnostics[] = new Diagnostic('id.invalid', $path, 'ID must start with an ASCII letter or digit and contain only letters, digits, dot, underscore, or hyphen.');
        }
    }

    /** @param list<int|string|bool> $values */
    private function isUnique(array $values): bool
    {
        $encoded = array_map(
            static fn (int|string|bool $value): string => get_debug_type($value) . ':' . json_encode($value, JSON_THROW_ON_ERROR),
            $values,
        );
        return count($encoded) === count(array_unique($encoded));
    }

    /** @param array<mixed> $values */
    private function containsOnlyScalars(array $values): bool
    {
        return array_all($values, static fn (mixed $value): bool => is_int($value) || is_string($value) || is_bool($value));
    }
}
