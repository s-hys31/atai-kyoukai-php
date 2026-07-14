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

    /** @return list<CoverageItem> */
    public function derive(Definition $definition): array
    {
        $diagnostics = $this->validator->validate($definition);
        if ($diagnostics !== []) { throw new \DomainException($diagnostics[0]->path . ': ' . $diagnostics[0]->message); }
        $items = [];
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
                    $items[] = new CoverageItem(
                        implode(':', [$definition->operation->id, $context->id, $dimension->id, $key]),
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
        return $items;
    }
}
