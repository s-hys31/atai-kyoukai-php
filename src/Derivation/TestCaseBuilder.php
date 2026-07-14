<?php

declare(strict_types=1);

namespace AtaiKyoukai\Derivation;

use AtaiKyoukai\Definition\Definition;
use AtaiKyoukai\Definition\Expectation;
use AtaiKyoukai\Internal\CanonicalValue;

final class TestCaseBuilder
{
    /**
     * @param list<CoverageItem> $items
     * @return list<TestCase>
     */
    public function build(Definition $definition, array $items): array
    {
        $items = (new CoverageItemOrder())->sort($definition, $items);
        /** @var array<string, TestCase> $cases */
        $cases = [];
        foreach ($items as $item) {
            $signature = $item->contextId . ':' . CanonicalValue::hash($item->fixture);
            if (!isset($cases[$signature])) {
                $cases[$signature] = new TestCase($item->contextId, $item->fixture, [$item], $item->expectations);
                continue;
            }
            $case = $cases[$signature];
            $cases[$signature] = new TestCase($case->contextId, $case->fixture, [...$case->coverageItems, $item], $this->mergeExpectations($case->expectations, $item->expectations));
        }
        return array_values($cases);
    }

    /**
     * @param list<Expectation> $left
     * @param list<Expectation> $right
     * @return list<Expectation>
     */
    private function mergeExpectations(array $left, array $right): array
    {
        $byId = [];
        foreach ([...$left, ...$right] as $expectation) { $byId[$expectation->id] = $expectation; }
        ksort($byId);
        return array_values($byId);
    }
}
