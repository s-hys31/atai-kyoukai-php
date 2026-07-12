<?php

declare(strict_types=1);

namespace AtaiKyoukai\Tests;

use AtaiKyoukai\Derivation\DerivationEngine;
use AtaiKyoukai\Tests\Fixtures\CreateOrderDefinition;
use AtaiKyoukai\Export\CoverageMatrixExporter;
use AtaiKyoukai\Export\Locale;
use AtaiKyoukai\Export\TestCaseListExporter;
use AtaiKyoukai\Definition\BvaMode;
use AtaiKyoukai\Definition\Definition;
use AtaiKyoukai\Definition\Factor;
use AtaiKyoukai\Definition\FactorSource;
use AtaiKyoukai\Definition\IntegerRange;
use AtaiKyoukai\Definition\Operation;
use AtaiKyoukai\Export\StaticHtmlExporter;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PresentationExportersTest extends TestCase
{
    #[Test]
    public function markdown_and_html_keep_pipes_inside_a_single_table_cell(): void
    {
        $definition = Definition::for(new Operation('pipe', 'POST', '/pipe'), BvaMode::TwoValue)
            ->withContext('default', labels: ['ja' => '通常|会員'])
            ->withFactor(Factor::integer('value', '入力|値', FactorSource::requestBody('/value'), 2, [new IntegerRange('range', 1, 3)]));
        $items = (new DerivationEngine())->derive($definition);

        $matrix = (new CoverageMatrixExporter())->export($definition, $items);
        self::assertStringContainsString('通常&#124;会員', $matrix);
        self::assertStringContainsString('入力&#124;値', $matrix);

        $html = (new StaticHtmlExporter())->export($definition, $items);
        self::assertStringContainsString('通常&#124;会員', $html);
        self::assertStringContainsString('入力&#124;値', $html);
    }

    #[Test]
    public function coverage_matrix_places_boundaries_horizontally_in_japanese(): void
    {
        [$definition, $items] = $this->example();
        $matrix = (new CoverageMatrixExporter())->export($definition, $items);

        self::assertStringContainsString('| 前提 | 入力因子 | 制約 | 入力元 | 下限直前 | 下限 | 下限直後 | 基準値 | 上限直前 | 上限 | 上限直後 |', $matrix);
        self::assertStringContainsString('| standard-member | 注文数 | quantity-range | リクエスト:/quantity | 0 | 1 | 2 | 3 | 4 | 5 | 6 |', $matrix);
        self::assertStringContainsString('| standard-member | 顧客保有ポイント | points-state | DB事前状態:db.customer.points | 99 | 100 | 101 | 500 | — | — | — |', $matrix);
        self::assertStringNotContainsString('HTTP', $matrix);
    }

    #[Test]
    public function english_matrix_is_available_without_changing_the_domain_model(): void
    {
        [$definition, $items] = $this->example();
        $matrix = (new CoverageMatrixExporter())->export($definition, $items, Locale::English);

        self::assertStringContainsString('| Context | Factor | Constraint | Source | Before lower | Lower | After lower | Baseline | Before upper | Upper | After upper |', $matrix);
        self::assertStringContainsString('request.body:/quantity', $matrix);
    }

    #[Test]
    public function case_list_separates_request_inputs_from_preconditions(): void
    {
        [$definition, $items] = $this->example();
        $cases = (new TestCaseListExporter())->export($definition, $items);

        self::assertSame(9, substr_count($cases, '| TC-'));
        self::assertStringContainsString('| ケースID | 前提 | 変更対象 | テスト理由 | リクエスト入力 | 事前状態 |', $cases);
        self::assertStringContainsString('注文数=3 | 顧客保有ポイント=99', $cases);
        self::assertStringContainsString('注文数=0 | 顧客保有ポイント=500', $cases);
        self::assertStringNotContainsString('HTTP', $cases);
        self::assertStringContainsString('| TC-001 | standard-member | 注文数=0 | 下限直前 |', $cases);
        self::assertStringContainsString('| TC-007 | standard-member | 顧客保有ポイント=99 | 境界直前 |', $cases);
    }

    /** @return array{\AtaiKyoukai\Definition\Definition, list<\AtaiKyoukai\Derivation\CoverageItem>} */
    private function example(): array
    {
        $definition = (new CreateOrderDefinition())->provide();
        return [$definition, (new DerivationEngine())->derive($definition)];
    }
}
