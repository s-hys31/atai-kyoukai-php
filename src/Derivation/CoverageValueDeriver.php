<?php

declare(strict_types=1);

namespace AtaiKyoukai\Derivation;

use AtaiKyoukai\Definition\AnalysisTechnique;
use AtaiKyoukai\Definition\BoundaryPolicy;
use AtaiKyoukai\Definition\CoverageDimension;
use AtaiKyoukai\Definition\Domain;
use AtaiKyoukai\Definition\EquivalencePartition;
use AtaiKyoukai\Definition\OrderedPartition;

/** @internal */
final class CoverageValueDeriver
{
    /** @return list<DerivedCoverageValue> */
    public function derive(CoverageDimension $dimension, BoundaryPolicy $policy): array
    {
        return $dimension->technique === AnalysisTechnique::EquivalencePartitioning
            ? $this->equivalence($dimension)
            : $this->boundaries($dimension, $policy);
    }

    /** @return list<DerivedCoverageValue> */
    private function equivalence(CoverageDimension $dimension): array
    {
        $values = [];
        foreach ($dimension->partitions as $partition) {
            if (!$partition instanceof EquivalencePartition) { throw new \DomainException('EP dimension requires equivalence partitions.'); }
            foreach ($partition->representatives as $representative) {
                $values[] = new DerivedCoverageValue($representative->value, $partition->id, $representative->id);
            }
        }
        return $values;
    }

    /** @return list<DerivedCoverageValue> */
    private function boundaries(CoverageDimension $dimension, BoundaryPolicy $policy): array
    {
        /** @var array<string, array{value: mixed, origins: list<BoundaryOrigin>}> $points */
        $points = [];
        foreach ($dimension->partitions as $partition) {
            if (!$partition instanceof OrderedPartition) { throw new \DomainException('BVA dimension requires ordered partitions.'); }
            foreach ([['minimum', $partition->minimum], ['maximum', $partition->maximum]] as [$side, $boundary]) {
                if ($boundary === null) { continue; }
                $this->add($points, $dimension->domain, $boundary, new BoundaryOrigin($partition->id, $side, $boundary, 'on'));
                if ($policy === BoundaryPolicy::ThreeValue) {
                    $before = $dimension->domain->predecessor($boundary);
                    $after = $dimension->domain->successor($boundary);
                    if ($before !== null) { $this->add($points, $dimension->domain, $before, new BoundaryOrigin($partition->id, $side, $boundary, 'before')); }
                    if ($after !== null) { $this->add($points, $dimension->domain, $after, new BoundaryOrigin($partition->id, $side, $boundary, 'after')); }
                } else {
                    $neighbor = $side === 'minimum' ? $dimension->domain->predecessor($boundary) : $dimension->domain->successor($boundary);
                    if ($neighbor !== null && $this->partitionFor($dimension, $neighbor) !== $partition->id) {
                        $this->add($points, $dimension->domain, $neighbor, new BoundaryOrigin($partition->id, $side, $boundary, $side === 'minimum' ? 'before' : 'after'));
                    }
                }
            }
        }
        uasort($points, fn (array $left, array $right): int => $dimension->domain->compare($left['value'], $right['value']));
        return array_map(fn (array $point): DerivedCoverageValue => new DerivedCoverageValue(
            $point['value'],
            $this->partitionFor($dimension, $point['value']),
            null,
            $point['origins'],
        ), array_values($points));
    }

    /** @param array<string, array{value: mixed, origins: list<BoundaryOrigin>}> $points */
    private function add(array &$points, Domain $domain, mixed $value, BoundaryOrigin $origin): void
    {
        $key = $domain->canonical($value);
        if (!isset($points[$key])) { $points[$key] = ['value' => $value, 'origins' => []]; }
        $points[$key]['origins'][] = $origin;
    }

    private function partitionFor(CoverageDimension $dimension, mixed $value): string
    {
        foreach ($dimension->partitions as $partition) {
            if ($partition instanceof OrderedPartition && $partition->contains($dimension->domain, $value)) { return $partition->id; }
        }
        throw new \DomainException("Derived value is not covered by a partition in {$dimension->id}.");
    }
}
