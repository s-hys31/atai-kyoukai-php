<?php

declare(strict_types=1);

namespace AtaiKyoukai\Derivation;

use AtaiKyoukai\Definition\Definition;
use AtaiKyoukai\Export\CoverageItemOrder;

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
            $signature = $item->contextId . ':' . json_encode($item->inputs, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            if (isset($cases[$signature])) {
                $existing = $cases[$signature];
                $cases[$signature] = new TestCase($existing->contextId, $existing->inputs, [...$existing->coverageItems, $item]);
            } else {
                $cases[$signature] = new TestCase($item->contextId, $item->inputs, [$item]);
            }
        }
        return array_values($cases);
    }
}
