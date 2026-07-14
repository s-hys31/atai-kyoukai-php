<?php

declare(strict_types=1);

namespace AtaiKyoukai\Export;

use AtaiKyoukai\Definition\Definition;
use AtaiKyoukai\Definition\DateDomain;
use AtaiKyoukai\Definition\DateTimeDomain;
use AtaiKyoukai\Definition\DecimalDomain;
use AtaiKyoukai\Definition\EquivalencePartition;
use AtaiKyoukai\Definition\Expectation;
use AtaiKyoukai\Definition\FiniteDomain;
use AtaiKyoukai\Definition\IntegerDomain;
use AtaiKyoukai\Definition\Operand;
use AtaiKyoukai\Definition\OrderedPartition;
use AtaiKyoukai\Definition\Predicate;
use AtaiKyoukai\Definition\Projection;
use AtaiKyoukai\Derivation\CoverageItem;
use AtaiKyoukai\Derivation\DerivationResult;
use AtaiKyoukai\Derivation\TestCaseBuilder;
use AtaiKyoukai\Internal\CanonicalValue;

final class CanonicalJsonExporter
{
    public function export(Definition $definition, DerivationResult $result): string
    {
        $items = $result->coverageItems;
        usort($items, static fn (CoverageItem $left, CoverageItem $right): int => $left->id <=> $right->id);
        $elements = array_map(static fn ($element): array => ['binding' => ['kind' => $element->binding->kind->value, 'locator' => $element->binding->locator], 'id' => $element->id, 'name' => $element->name, 'type' => $element->type->value], array_values($definition->elements));
        usort($elements, static fn (array $left, array $right): int => $left['id'] <=> $right['id']);
        $contexts = array_map(fn ($context): array => ['baseline' => CanonicalValue::normalize($definition->baselineFor($context)), 'description' => $context->description, 'id' => $context->id, 'labels' => (object) CanonicalValue::normalize($context->labels)], array_values($definition->contexts));
        usort($contexts, static fn (array $left, array $right): int => $left['id'] <=> $right['id']);
        $dimensions = [];
        foreach ($definition->dimensions as $dimension) {
            $partitions = array_map(static fn ($partition): array => $partition instanceof OrderedPartition
                ? ['id' => $partition->id, 'kind' => 'ordered', 'labels' => (object) CanonicalValue::normalize($partition->labels), 'maximum' => $partition->maximum, 'minimum' => $partition->minimum]
                : ['id' => $partition->id, 'kind' => 'equivalence', 'labels' => (object) CanonicalValue::normalize($partition->labels), 'remaining' => $partition instanceof EquivalencePartition ? $partition->remaining : false, 'representatives' => $partition instanceof EquivalencePartition ? array_map(static fn ($representative): array => ['id' => $representative->id, 'value' => $representative->value], $partition->representatives) : [], 'values' => $partition instanceof EquivalencePartition ? $partition->values : []], $dimension->partitions);
            $domain = ['maximum' => $dimension->domain->maximum(), 'minimum' => $dimension->domain->minimum(), 'ordered' => $dimension->domain->ordered(), 'type' => $dimension->domain->type()];
            if ($dimension->domain instanceof IntegerDomain) { $domain['step'] = $dimension->domain->step; }
            if ($dimension->domain instanceof DecimalDomain) { $domain['scale'] = $dimension->domain->scale; $domain['step'] = $dimension->domain->step; }
            if ($dimension->domain instanceof DateDomain) { $domain['stepDays'] = $dimension->domain->stepDays; }
            if ($dimension->domain instanceof DateTimeDomain) { $domain['stepSeconds'] = $dimension->domain->stepSeconds; }
            if ($dimension->domain instanceof FiniteDomain) { $domain['values'] = $dimension->domain->values; }
            $dimensions[] = ['contexts' => $dimension->contextIds, 'domain' => $domain, 'id' => $dimension->id, 'name' => $dimension->name, 'partitions' => $partitions, 'projection' => ['expression' => $this->projection($dimension->projection), 'kind' => $dimension->projection->kind, 'references' => $dimension->projection->references()], 'technique' => $dimension->technique->value];
        }
        usort($dimensions, static fn (array $left, array $right): int => $left['id'] <=> $right['id']);
        $coverage = array_map(fn (CoverageItem $item): array => ['contextId' => $item->contextId, 'dimensionId' => $item->dimensionId, 'expectations' => $this->expectations($item->expectations), 'fixture' => (object) CanonicalValue::normalize($item->fixture), 'id' => $item->id, 'origins' => array_map(static fn ($origin): array => ['boundaryValue' => $origin->boundaryValue, 'partitionId' => $origin->partitionId, 'relativePosition' => $origin->relativePosition, 'side' => $origin->side], $item->origins), 'partitionId' => $item->partitionId, 'technique' => $item->technique->value, 'value' => $item->value], $items);
        $cases = [];
        foreach ((new TestCaseBuilder())->build($definition, $items) as $index => $case) { $cases[] = ['contextId' => $case->contextId, 'coverageItemIds' => array_map(static fn ($item): string => $item->id, $case->coverageItems), 'expectations' => $this->expectations($case->expectations), 'fixture' => (object) CanonicalValue::normalize($case->fixture), 'id' => sprintf('TC-%03d', $index + 1)]; }
        $constraints = array_map(fn ($constraint): array => array_filter([
            'elementId' => $constraint->elementId,
            'fields' => $constraint->fields,
            'id' => $constraint->id,
            'kind' => $constraint->kind,
            'nullsDistinct' => $constraint->kind === 'unique' ? $constraint->nullsDistinct : null,
            'predicate' => $constraint->predicate === null ? null : $this->predicate($constraint->predicate),
            'referencedElementId' => $constraint->referencedElementId,
            'referencedFields' => $constraint->referencedFields === [] ? null : $constraint->referencedFields,
        ], static fn (mixed $value): bool => $value !== null), array_values($definition->databaseConstraints));
        usort($constraints, static fn (array $left, array $right): int => $left['id'] <=> $right['id']);
        $exclusions = array_map(static fn ($excluded): array => [
            'contextId' => $excluded->contextId,
            'dimensionId' => $excluded->dimensionId,
            'id' => $excluded->id,
            'origins' => array_map(static fn ($origin): array => ['boundaryValue' => $origin->boundaryValue, 'partitionId' => $origin->partitionId, 'relativePosition' => $origin->relativePosition, 'side' => $origin->side], $excluded->origins),
            'partitionId' => $excluded->partitionId,
            'technique' => $excluded->technique->value,
            'value' => $excluded->value,
            'violations' => array_map(static fn ($violation): array => ['code' => $violation->code, 'constraintId' => $violation->constraintId, 'elementId' => $violation->elementId, 'message' => $violation->message, 'rowIndexes' => $violation->rowIndexes], $excluded->violations),
        ], $result->exclusions);
        $document = ['boundaryPolicy' => $definition->boundaryPolicy->value, 'contexts' => $contexts, 'coverageItems' => $coverage, 'databaseConstraints' => $constraints, 'dimensions' => $dimensions, 'elements' => $elements, 'exclusions' => $exclusions, 'operation' => ['id' => $definition->operation->id, 'method' => $definition->operation->method, 'path' => $definition->operation->path], 'schemaVersion' => '3', 'testCases' => $cases];
        return json_encode($document, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
    }
    /**
     * @param list<Expectation> $expectations
     * @return list<array<string, mixed>>
     */
    private function expectations(array $expectations): array { return array_map(static fn (Expectation $expectation): array => ['description' => $expectation->description, 'expected' => $expectation->expected, 'id' => $expectation->id, 'matcher' => $expectation->matcher->value, 'observable' => ['kind' => $expectation->observable->kind, 'locator' => $expectation->observable->locator], 'specificationReference' => $expectation->specificationReference], $expectations); }

    /** @return array<string, mixed> */
    private function projection(Projection $projection): array
    {
        $expression = ['kind' => $projection->kind];
        if ($projection->elementId !== null) { $expression['elementId'] = $projection->elementId; }
        if ($projection->left !== null) { $expression['left'] = $this->projection($projection->left); }
        if ($projection->right !== null) { $expression['right'] = $this->projection($projection->right); }
        if ($projection->kind === 'constant') { $expression['value'] = $projection->constant; }
        if ($projection->predicate !== null) { $expression['predicate'] = $this->predicate($projection->predicate); }
        if ($projection->pattern !== null) { $expression['pattern'] = $projection->pattern; }
        return $expression;
    }

    /** @return array<string, mixed> */
    private function predicate(Predicate $predicate): array
    {
        $expression = ['operator' => $predicate->operator];
        if ($predicate->left !== null) { $expression['left'] = $this->operand($predicate->left); }
        if ($predicate->right !== null) { $expression['right'] = $this->operand($predicate->right); }
        if ($predicate->children !== []) { $expression['children'] = array_map($this->predicate(...), $predicate->children); }
        return $expression;
    }

    /** @return array{kind: string, value: mixed} */
    private function operand(Operand $operand): array { return ['kind' => $operand->kind, 'value' => $operand->value]; }
}
