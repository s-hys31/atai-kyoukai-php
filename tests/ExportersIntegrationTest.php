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
use AtaiKyoukai\Tests\Fixtures\CreateOrderDefinition;
use AtaiKyoukai\Tests\Fixtures\CreateOrderWithCouponDefinition;
use AtaiKyoukai\Export\CoverageItemListExporter;
use AtaiKyoukai\Export\CsvTestCaseExporter;
use AtaiKyoukai\Export\CoverageDiffExporter;
use AtaiKyoukai\Export\StaticHtmlExporter;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ExportersIntegrationTest extends TestCase
{
    #[Test]
    public function csv_html_and_coverage_outputs_share_the_same_derived_model(): void
    {
        $definition = (new CreateOrderWithCouponDefinition())->provide();
        $items = (new DerivationEngine())->derive($definition);

        $csv = (new CsvTestCaseExporter())->export($definition, $items);
        self::assertStringStartsWith('ケースID,前提,変更対象', $csv);
        self::assertSame(19, count(array_filter(explode("\n", $csv))), 'Header + 18 executable cases.');

        $coverage = (new CoverageItemListExporter())->export($definition, $items);
        self::assertSame(21, substr_count($coverage, '| create-order-with-coupon:'));
        self::assertStringContainsString('| EP | ep:missing | 項目なし | 必須項目不足 |', $coverage);

        $html = (new StaticHtmlExporter())->export($definition, $items);
        self::assertStringContainsString('<!doctype html>', $html);
        self::assertStringContainsString('<h2>境界値網羅マトリクス</h2>', $html);
        self::assertStringContainsString('<h2>テストケース一覧</h2>', $html);
        self::assertStringContainsString('<h2>Coverage Item一覧</h2>', $html);
        self::assertStringNotContainsString('<script', $html);
    }

    #[Test]
    public function coverage_diff_reports_added_removed_changed_and_unchanged_items(): void
    {
        $before = $this->rangeDefinition(5, 'same-operation');
        $after = $this->rangeDefinition(6, 'same-operation');
        $removedSource = $this->rangeDefinition(5, 'removed-operation');
        $engine = new DerivationEngine();

        $changed = (new CoverageDiffExporter())->export($engine->derive($before), $engine->derive($after));
        self::assertStringContainsString('| changed | same-operation:default:value:range:upper:0 |', $changed);
        self::assertStringContainsString('| unchanged | same-operation:default:value:range:lower:0 |', $changed);

        $addedRemoved = (new CoverageDiffExporter())->export($engine->derive($removedSource), $engine->derive($after));
        self::assertStringContainsString('| added | same-operation:', $addedRemoved);
        self::assertStringContainsString('| removed | removed-operation:', $addedRemoved);

        $missingDiff = (new CoverageDiffExporter())->export(
            $engine->derive((new CreateOrderDefinition())->provide()),
            $engine->derive((new CreateOrderWithCouponDefinition())->provide()),
        );
        self::assertStringContainsString('"value":{"kind":"missing"}', $missingDiff);
    }

    private function rangeDefinition(int $maximum, string $operationId): Definition
    {
        return Definition::for(new Operation($operationId, 'POST', '/value'), BvaMode::ThreeValue)
            ->withContext('default', ['value' => 3])
            ->withFactor(Factor::integer('value', '値', FactorSource::requestBody('/value'), 3, [new IntegerRange('range', 1, $maximum)]));
    }
}
