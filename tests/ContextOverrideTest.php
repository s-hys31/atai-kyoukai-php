<?php

declare(strict_types=1);

namespace AtaiKyoukai\Tests;

use AtaiKyoukai\Definition\BvaMode;
use AtaiKyoukai\Definition\Definition;
use AtaiKyoukai\Definition\Factor;
use AtaiKyoukai\Definition\FactorSource;
use AtaiKyoukai\Definition\IntegerRange;
use AtaiKyoukai\Definition\Operation;
use AtaiKyoukai\Derivation\DerivationEngine;
use AtaiKyoukai\Derivation\TestCaseBuilder;
use AtaiKyoukai\Export\CoverageMatrixExporter;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ContextOverrideTest extends TestCase
{
    #[Test]
    public function contexts_can_name_and_override_boundaries_without_a_cartesian_product(): void
    {
        $factor = Factor::integer('amount', '購入金額', FactorSource::requestBody('/amount'), 25_000, [new IntegerRange('limit', 1, 50_000)]);
        $definition = Definition::for(new Operation('purchase', 'POST', '/purchase'), BvaMode::ThreeValue)
            ->withContext('standard', ['amount' => 25_000], labels: ['ja' => '通常会員'], description: '通常会員の上限')
            ->withContext('gold', ['amount' => 75_000], constraintOverrides: ['amount' => [new IntegerRange('limit', 1, 100_000)]], labels: ['ja' => 'ゴールド会員'])
            ->withFactor($factor);

        $items = (new DerivationEngine())->derive($definition);
        self::assertCount(12, $items);
        self::assertCount(12, (new TestCaseBuilder())->build($definition, $items), 'Identical-looking values in different contexts must not merge.');
        $matrix = (new CoverageMatrixExporter())->export($definition, $items);
        self::assertStringContainsString('| 通常会員 |', $matrix);
        self::assertStringContainsString('| ゴールド会員 |', $matrix);
        self::assertStringContainsString('| 99999 | 100000 | 100001 |', $matrix);
    }
}
