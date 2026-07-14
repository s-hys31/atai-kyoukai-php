<?php

declare(strict_types=1);

namespace AtaiKyoukai\Derivation;

use AtaiKyoukai\Definition\AnalysisTechnique;
use AtaiKyoukai\Definition\Definition;
use AtaiKyoukai\Internal\CanonicalValue;
use AtaiKyoukai\Validation\DefinitionValidator;

final class DerivationEngine
{
    public function __construct(private readonly DefinitionValidator $validator = new DefinitionValidator()) {}

    public function derive(Definition $definition): DerivationResult
    {
        $diagnostics = $this->validator->validate($definition);
        if ($diagnostics !== []) { throw new \DomainException($diagnostics[0]->path . ': ' . $diagnostics[0]->message); }
        $items = []; $exclusions = []; $constraintEvaluator = new DatabaseConstraintEvaluator();
        $valueDeriver = new CoverageValueDeriver();
        foreach ($definition->contexts as $context) {
            $baseline = $definition->baselineFor($context);
            foreach ($definition->dimensions as $dimension) {
                if (!$dimension->appliesTo($context->id)) { continue; }
                foreach ($valueDeriver->derive($dimension, $definition->boundaryPolicy) as $coverageValue) {
                    $fixture = $dimension->materializer->materialize($baseline, $coverageValue->value, $dimension->projection);
                    $technique = $dimension->technique === AnalysisTechnique::BoundaryValueAnalysis ? CoverageTechnique::BoundaryValueAnalysis : CoverageTechnique::EquivalencePartitioning;
                    $key = $technique === CoverageTechnique::BoundaryValueAnalysis
                        ? 'bva:' . hash('sha256', $dimension->domain->canonical($coverageValue->value))
                        : 'ep:' . $coverageValue->partitionId . ':' . $coverageValue->representativeId;
                    $normalizedFixture = CanonicalValue::normalize($fixture);
                    if (!is_array($normalizedFixture)) { throw new \LogicException('A fixture must be an object.'); }
                    /** @var array<string, mixed> $normalizedFixture */
                    $id = implode(':', [$definition->operation->id, $context->id, $dimension->id, $key]);
                    $violations = $constraintEvaluator->violations($definition, $normalizedFixture);
                    if ($violations !== []) {
                        $exclusions[] = new ExcludedCoverageItem($id, $context->id, $dimension->id, $coverageValue->partitionId, $technique, $coverageValue->value, $coverageValue->origins, $violations);
                        continue;
                    }
                    $items[] = new CoverageItem(
                        $id,
                        $context->id,
                        $dimension->id,
                        $coverageValue->partitionId,
                        $technique,
                        $coverageValue->value,
                        $coverageValue->origins,
                        $normalizedFixture,
                        $dimension->expectationsFor($coverageValue->partitionId),
                    );
                }
            }
        }
        usort($items, static fn (CoverageItem $left, CoverageItem $right): int => $left->id <=> $right->id);
        usort($exclusions, static fn (ExcludedCoverageItem $left, ExcludedCoverageItem $right): int => $left->id <=> $right->id);
        return new DerivationResult($items, $exclusions);
    }
}
