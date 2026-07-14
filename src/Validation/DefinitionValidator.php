<?php

declare(strict_types=1);

namespace AtaiKyoukai\Validation;

use AtaiKyoukai\Definition\AnalysisTechnique;
use AtaiKyoukai\Definition\CoverageDimension;
use AtaiKyoukai\Definition\Definition;
use AtaiKyoukai\Definition\EquivalencePartition;
use AtaiKyoukai\Definition\FiniteDomain;
use AtaiKyoukai\Definition\BindingKind;
use AtaiKyoukai\Definition\DataType;
use AtaiKyoukai\Derivation\DatabaseConstraintEvaluator;
use AtaiKyoukai\Definition\OrderedPartition;
use AtaiKyoukai\Definition\PartitionDefinition;
use AtaiKyoukai\Derivation\CoverageValueDeriver;

final class DefinitionValidator
{
    private const ID_PATTERN = '/^[A-Za-z0-9][A-Za-z0-9._-]*$/D';

    /** @return list<Diagnostic> */
    public function validate(Definition $definition): array
    {
        $diagnostics = [];
        $this->id($definition->operation->id, 'operation.id', $diagnostics);
        if ($definition->elements === []) { $diagnostics[] = new Diagnostic('element.missing', 'elements', 'At least one data element is required.'); }
        if ($definition->dimensions === []) { $diagnostics[] = new Diagnostic('dimension.missing', 'dimensions', 'At least one coverage dimension is required.'); }
        if ($definition->contexts === []) { $diagnostics[] = new Diagnostic('context.missing', 'contexts', 'At least one context is required.'); }

        foreach ($definition->elements as $element) { $this->id($element->id, "elements.{$element->id}.id", $diagnostics); }
        foreach ($definition->databaseConstraints as $constraint) {
            $path = "databaseConstraints.{$constraint->id}";
            $this->id($constraint->id, $path . '.id', $diagnostics);
            foreach ($constraint->referencedElements() as $elementId) {
                $element = $definition->elements[$elementId] ?? null;
                if ($element === null) { $diagnostics[] = new Diagnostic('database_constraint.element_unknown', $path, "Constraint refers to unknown data element {$elementId}."); continue; }
                if ($element->type !== DataType::Dataset || $element->binding->kind !== BindingKind::Database) { $diagnostics[] = new Diagnostic('database_constraint.element_type', $path, 'Database constraints require database-bound dataset elements.'); }
            }
            foreach ($constraint->predicate?->references() ?? [] as $elementId) {
                if (!isset($definition->elements[$elementId])) { $diagnostics[] = new Diagnostic('database_constraint.element_unknown', $path . '.predicate', "Check predicate refers to unknown data element {$elementId}."); }
            }
            if ($constraint->kind === 'foreign-key') {
                $hasReferencedKey = array_any($definition->databaseConstraints, static fn ($candidate): bool => in_array($candidate->kind, ['primary-key', 'unique'], true) && $candidate->elementId === $constraint->referencedElementId && $candidate->fields === $constraint->referencedFields);
                if (!$hasReferencedKey) { $diagnostics[] = new Diagnostic('database_constraint.reference_not_unique', $path, 'Foreign key must reference a declared primary or unique key.'); }
            }
        }
        foreach ($definition->contexts as $context) {
            $this->id($context->id, "contexts.{$context->id}.id", $diagnostics);
            foreach (array_keys($context->baselineOverrides) as $elementId) {
                if (!isset($definition->elements[$elementId])) { $diagnostics[] = new Diagnostic('baseline.element_unknown', "contexts.{$context->id}.baselineOverrides.{$elementId}", 'Baseline override refers to an unknown data element.'); }
            }
            if ($diagnostics === [] || !array_any($diagnostics, static fn (Diagnostic $diagnostic): bool => str_starts_with($diagnostic->code, 'database_constraint.'))) {
                try {
                    foreach ((new DatabaseConstraintEvaluator())->violations($definition, $definition->baselineFor($context)) as $violation) {
                        $diagnostics[] = new Diagnostic('database_constraint.baseline_violation', "contexts.{$context->id}.baseline", "{$violation->constraintId}: {$violation->message}");
                    }
                } catch (\Throwable $exception) {
                    $diagnostics[] = new Diagnostic('database_constraint.baseline_violation', "contexts.{$context->id}.baseline", $exception->getMessage());
                }
            }
        }
        foreach ($definition->dimensions as $dimension) { $this->dimension($definition, $dimension, $diagnostics); }
        return $diagnostics;
    }

    /** @param list<Diagnostic> $diagnostics */
    private function dimension(Definition $definition, CoverageDimension $dimension, array &$diagnostics): void
    {
        $path = "dimensions.{$dimension->id}";
        $this->id($dimension->id, $path . '.id', $diagnostics);
        foreach ($dimension->projection->references() as $elementId) {
            if (!isset($definition->elements[$elementId])) { $diagnostics[] = new Diagnostic('projection.element_unknown', $path . '.projection', "Projection refers to unknown data element {$elementId}."); }
        }
        foreach ($dimension->contextIds as $contextId) {
            if (!isset($definition->contexts[$contextId])) { $diagnostics[] = new Diagnostic('dimension.context_unknown', $path . '.contextIds', "Dimension refers to unknown context {$contextId}."); }
        }
        foreach (array_filter([$dimension->materializer->elementId, $dimension->materializer->solveFor]) as $elementId) {
            if (!isset($definition->elements[$elementId])) { $diagnostics[] = new Diagnostic('materializer.element_unknown', $path . '.materializer', "Materializer refers to unknown data element {$elementId}."); }
        }
        $partitionIds = [];
        foreach ($dimension->partitions as $index => $partition) {
            $this->id($partition->id, "{$path}.partitions.{$index}.id", $diagnostics);
            if (isset($partitionIds[$partition->id])) { $diagnostics[] = new Diagnostic('partition.duplicate', "{$path}.partitions.{$index}.id", 'Partition ids must be unique within a dimension.'); }
            $partitionIds[$partition->id] = true;
        }
        foreach ($dimension->expectationRules as $rule) {
            if (!isset($partitionIds[$rule->partitionId])) { $diagnostics[] = new Diagnostic('expectation.partition_unknown', $path . '.expectationRules', "Expectation refers to unknown partition {$rule->partitionId}."); }
        }
        if ($dimension->technique === AnalysisTechnique::BoundaryValueAnalysis) { $this->orderedPartitions($dimension, $path, $diagnostics); }
        else { $this->equivalencePartitions($dimension, $path, $diagnostics); }

        foreach ($definition->contexts as $context) {
            if (!$dimension->appliesTo($context->id)) { continue; }
            $fixture = $definition->baselineFor($context);
            try {
                $baseline = $dimension->projection->evaluate($fixture);
                if (!$dimension->domain->contains($baseline)) { throw new \DomainException('Projected baseline is outside the domain.'); }
                $this->partitionFor($dimension, $baseline);
                foreach ((new CoverageValueDeriver())->derive($dimension, $definition->boundaryPolicy) as $coverageValue) {
                    $materialized = $dimension->materializer->materialize($fixture, $coverageValue->value, $dimension->projection);
                    $actual = $dimension->projection->evaluate($materialized);
                    if (!$dimension->domain->contains($actual) || $dimension->domain->canonical($actual) !== $dimension->domain->canonical($coverageValue->value)) {
                        throw new \DomainException('Materialized fixture does not reproduce the target coverage value.');
                    }
                }
            } catch (\Throwable $exception) {
                $diagnostics[] = new Diagnostic('dimension.infeasible', "{$path}.contexts.{$context->id}", $exception->getMessage());
            }
        }
    }

    /** @param list<Diagnostic> $diagnostics */
    private function orderedPartitions(CoverageDimension $dimension, string $path, array &$diagnostics): void
    {
        if (!$dimension->domain->ordered()) { $diagnostics[] = new Diagnostic('domain.unordered', $path . '.domain', 'BVA requires an ordered domain.'); return; }
        if (!array_all($dimension->partitions, static fn (PartitionDefinition $partition): bool => $partition instanceof OrderedPartition)) { $diagnostics[] = new Diagnostic('partition.type', $path . '.partitions', 'BVA requires ordered partitions.'); return; }
        /** @var list<OrderedPartition> $partitions */
        $partitions = $dimension->partitions;
        usort($partitions, function (OrderedPartition $left, OrderedPartition $right) use ($dimension): int {
            if ($left->minimum === null) { return -1; }
            if ($right->minimum === null) { return 1; }
            return $dimension->domain->compare($left->minimum, $right->minimum);
        });
        foreach ($partitions as $partition) {
            if (($partition->minimum !== null && !$dimension->domain->contains($partition->minimum)) || ($partition->maximum !== null && !$dimension->domain->contains($partition->maximum)) || ($partition->minimum !== null && $partition->maximum !== null && $dimension->domain->compare($partition->minimum, $partition->maximum) > 0)) {
                $diagnostics[] = new Diagnostic('partition.bounds', $path . '.partitions.' . $partition->id, 'Partition bounds must be ordered and inside the domain.');
            }
        }
        $first = $partitions[0]; $last = $partitions[count($partitions) - 1];
        if (!$this->sameBound($dimension, $first->minimum, $dimension->domain->minimum())) { $diagnostics[] = new Diagnostic('partition.gap', $path . '.partitions', 'First partition must start at the domain minimum.'); }
        if (!$this->sameBound($dimension, $last->maximum, $dimension->domain->maximum())) { $diagnostics[] = new Diagnostic('partition.gap', $path . '.partitions', 'Last partition must end at the domain maximum.'); }
        for ($index = 1; $index < count($partitions); $index++) {
            $previous = $partitions[$index - 1]; $current = $partitions[$index];
            if ($previous->maximum === null || $current->minimum === null || $dimension->domain->successor($previous->maximum) === null || $dimension->domain->compare($dimension->domain->successor($previous->maximum), $current->minimum) !== 0) {
                $diagnostics[] = new Diagnostic('partition.coverage', $path . '.partitions', "Partitions {$previous->id} and {$current->id} overlap or leave a gap.");
            }
        }
    }

    /** @param list<Diagnostic> $diagnostics */
    private function equivalencePartitions(CoverageDimension $dimension, string $path, array &$diagnostics): void
    {
        if (!array_all($dimension->partitions, static fn (PartitionDefinition $partition): bool => $partition instanceof EquivalencePartition)) { $diagnostics[] = new Diagnostic('partition.type', $path . '.partitions', 'EP requires equivalence partitions.'); return; }
        /** @var list<EquivalencePartition> $partitions */
        $partitions = $dimension->partitions;
        $remaining = array_values(array_filter($partitions, static fn (EquivalencePartition $partition): bool => $partition->remaining));
        if (count($remaining) > 1 || ($remaining !== [] && $partitions[count($partitions) - 1] !== $remaining[0])) { $diagnostics[] = new Diagnostic('partition.remaining', $path . '.partitions', 'At most one remaining partition is allowed and it must be last.'); }
        if ($dimension->domain instanceof FiniteDomain) {
            foreach ($dimension->domain->values as $value) {
                try { $this->partitionFor($dimension, $value); } catch (\Throwable $exception) { $diagnostics[] = new Diagnostic('partition.coverage', $path . '.partitions', $exception->getMessage()); }
            }
        } elseif ($remaining === []) {
            $diagnostics[] = new Diagnostic('partition.coverage', $path . '.partitions', 'An infinite EP domain requires a remaining partition.');
        }
        foreach ($partitions as $partition) {
            foreach ($partition->representatives as $representative) {
                if (!$dimension->domain->contains($representative->value)) { $diagnostics[] = new Diagnostic('representative.domain', $path . '.partitions.' . $partition->id, 'Representative is outside the domain.'); continue; }
                try { if ($this->partitionFor($dimension, $representative->value) !== $partition->id) { throw new \DomainException('Representative belongs to a different partition.'); } } catch (\Throwable $exception) { $diagnostics[] = new Diagnostic('representative.partition', $path . '.partitions.' . $partition->id, $exception->getMessage()); }
            }
        }
    }

    private function partitionFor(CoverageDimension $dimension, mixed $value): string
    {
        $matches = [];
        $matchedEarlier = false;
        foreach ($dimension->partitions as $partition) {
            $contains = $partition instanceof OrderedPartition
                ? $partition->contains($dimension->domain, $value)
                : ($partition instanceof EquivalencePartition && $partition->contains($value, $matchedEarlier));
            if ($contains) { $matches[] = $partition->id; $matchedEarlier = true; }
        }
        if (count($matches) !== 1) { throw new \DomainException('Every domain value must belong to exactly one partition.'); }
        return $matches[0];
    }

    private function sameBound(CoverageDimension $dimension, mixed $left, mixed $right): bool { return $left === null || $right === null ? $left === $right : $dimension->domain->compare($left, $right) === 0; }
    /** @param list<Diagnostic> $diagnostics */
    private function id(string $id, string $path, array &$diagnostics): void { if (preg_match(self::ID_PATTERN, $id) !== 1) { $diagnostics[] = new Diagnostic('id.invalid', $path, 'ID must use ASCII letters, digits, dot, underscore, or hyphen.'); } }
}
