<?php

declare(strict_types=1);

namespace AtaiKyoukai\Tests;

use AtaiKyoukai\Definition\BoundaryPolicy;
use AtaiKyoukai\Derivation\DerivationEngine;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class BoundaryValueAnalysisTest extends TestCase
{
    #[Test]
    public function three_value_bva_uses_boundary_and_both_neighbors(): void
    {
        $items = (new DerivationEngine())->derive(DefinitionFactory::acceptedRange())->coverageItems;
        $values = array_column($items, 'value'); sort($values);
        $fixtures = array_map(static function ($item): int { $value = $item->fixture['attempts']; self::assertIsInt($value); return $value; }, $items); sort($fixtures);
        self::assertSame([1, 2, 3, 4, 6, 7, 8, 9, 10], $values);
        self::assertSame($values, $fixtures);
    }

    #[Test]
    public function two_value_bva_uses_partition_boundaries_only(): void
    {
        $items = (new DerivationEngine())->derive(DefinitionFactory::acceptedRange(BoundaryPolicy::TwoValue))->coverageItems;
        $values = array_column($items, 'value'); sort($values);
        self::assertSame([1, 2, 3, 7, 8, 10], $values);
    }

    #[Test]
    public function identifiers_are_stable_when_boundary_origins_are_aggregated(): void
    {
        $engine = new DerivationEngine();
        $first = array_column($engine->derive(DefinitionFactory::acceptedRange())->coverageItems, 'id');
        $second = array_column($engine->derive(DefinitionFactory::acceptedRange())->coverageItems, 'id');
        self::assertSame($first, $second);
        self::assertCount(count(array_unique($first)), $first);
    }
}
