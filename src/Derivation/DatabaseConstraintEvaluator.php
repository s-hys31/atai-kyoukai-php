<?php

declare(strict_types=1);

namespace AtaiKyoukai\Derivation;

use AtaiKyoukai\Definition\DatabaseConstraint;
use AtaiKyoukai\Definition\Definition;
use AtaiKyoukai\Internal\CanonicalValue;

/** @internal */
final class DatabaseConstraintEvaluator
{
    /**
     * @param array<string, mixed> $fixture
     * @return list<ConstraintViolation>
     */
    public function violations(Definition $definition, array $fixture): array
    {
        /** @var list<ConstraintViolation> $violations */
        $violations = [];
        foreach ($definition->databaseConstraints as $constraint) {
            foreach ($this->evaluate($constraint, $fixture) as $violation) { $violations[] = $violation; }
        }
        usort($violations, static fn (ConstraintViolation $a, ConstraintViolation $b): int => [$a->constraintId, $a->rowIndexes] <=> [$b->constraintId, $b->rowIndexes]);
        return $violations;
    }

    /**
     * @param array<string, mixed> $fixture
     * @return list<ConstraintViolation>
     */
    private function evaluate(DatabaseConstraint $constraint, array $fixture): array
    {
        $rows = $this->rows($fixture, $constraint->elementId);
        return match ($constraint->kind) {
            'primary-key' => [...$this->required($constraint, $rows), ...$this->unique($constraint, $rows)],
            'unique' => $this->unique($constraint, $rows),
            'not-null' => $this->required($constraint, $rows),
            'foreign-key' => $this->foreignKey($constraint, $rows, $this->rows($fixture, (string) $constraint->referencedElementId)),
            'check' => $this->check($constraint, $rows, $fixture),
            default => throw new \LogicException("Unknown database constraint: {$constraint->kind}"),
        };
    }

    /**
     * @param array<string, mixed> $fixture
     * @return list<array<string, mixed>>
     */
    private function rows(array $fixture, string $elementId): array
    {
        $rows = $fixture[$elementId] ?? throw new \DomainException("Database constraint element is missing: {$elementId}");
        if (!is_array($rows) || !array_is_list($rows) || !array_all($rows, static fn (mixed $row): bool => is_array($row) && !array_is_list($row))) {
            throw new \DomainException("Database constraint requires a dataset: {$elementId}");
        }
        /** @var list<array<string, mixed>> $rows */
        return $rows;
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<ConstraintViolation>
     */
    private function required(DatabaseConstraint $constraint, array $rows): array
    {
        $result = [];
        foreach ($rows as $index => $row) {
            foreach ($constraint->fields as $field) {
                if (!array_key_exists($field, $row) || $row[$field] === null) {
                    $result[] = new ConstraintViolation($constraint->id, 'not-null', $constraint->elementId, [$index], "Field {$field} must be present and non-null.");
                }
            }
        }
        return $result;
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<ConstraintViolation>
     */
    private function unique(DatabaseConstraint $constraint, array $rows): array
    {
        $seen = []; $result = [];
        foreach ($rows as $index => $row) {
            $values = array_map(static fn (string $field): mixed => $row[$field] ?? null, $constraint->fields);
            if ($constraint->nullsDistinct && in_array(null, $values, true)) { continue; }
            $key = CanonicalValue::encode($values);
            if (isset($seen[$key])) { $result[] = new ConstraintViolation($constraint->id, 'duplicate-key', $constraint->elementId, [$seen[$key], $index], 'Key fields must be unique.'); }
            else { $seen[$key] = $index; }
        }
        return $result;
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @param list<array<string, mixed>> $parents
     * @return list<ConstraintViolation>
     */
    private function foreignKey(DatabaseConstraint $constraint, array $rows, array $parents): array
    {
        $keys = [];
        foreach ($parents as $parent) { $keys[CanonicalValue::encode(array_map(static fn (string $field): mixed => $parent[$field] ?? null, $constraint->referencedFields))] = true; }
        $result = [];
        foreach ($rows as $index => $row) {
            $values = array_map(static fn (string $field): mixed => $row[$field] ?? null, $constraint->fields);
            if (in_array(null, $values, true)) { continue; }
            if (!isset($keys[CanonicalValue::encode($values)])) { $result[] = new ConstraintViolation($constraint->id, 'foreign-key', $constraint->elementId, [$index], 'Referenced key does not exist.'); }
        }
        return $result;
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @param array<string, mixed> $fixture
     * @return list<ConstraintViolation>
     */
    private function check(DatabaseConstraint $constraint, array $rows, array $fixture): array
    {
        $result = [];
        foreach ($rows as $index => $row) {
            try { $matches = ($constraint->predicate ?? throw new \LogicException('Check predicate is missing.'))->matches($row, $fixture); }
            catch (\Throwable $exception) { $matches = false; }
            if (!$matches) { $result[] = new ConstraintViolation($constraint->id, 'check', $constraint->elementId, [$index], 'Row does not satisfy the check predicate.'); }
        }
        return $result;
    }
}
