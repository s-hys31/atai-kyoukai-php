<?php

declare(strict_types=1);

namespace AtaiKyoukai\Tests;

use AtaiKyoukai\Definition\BvaMode;
use AtaiKyoukai\Definition\Definition;
use AtaiKyoukai\Definition\Factor;
use AtaiKyoukai\Definition\FactorSource;
use AtaiKyoukai\Definition\Operation;
use AtaiKyoukai\Definition\StringLength;
use AtaiKyoukai\Definition\StringPattern;
use AtaiKyoukai\Derivation\CoverageTechnique;
use AtaiKyoukai\Derivation\DerivationEngine;
use AtaiKyoukai\Derivation\CoverageItem;
use AtaiKyoukai\Tests\Fixtures\CreateOrderWithCouponDefinition;
use AtaiKyoukai\Export\CoverageMatrixExporter;
use AtaiKyoukai\Export\TestCaseListExporter;
use AtaiKyoukai\Derivation\TestCaseBuilder;
use AtaiKyoukai\Definition\MissingValue;
use AtaiKyoukai\Export\Locale;
use AtaiKyoukai\Export\ValueFormatter;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class StringDerivationTest extends TestCase
{
    #[Test]
    public function context_override_constraints_are_used_as_one_coherent_set(): void
    {
        $definition = Definition::for(new Operation('override', 'POST', '/override'), BvaMode::ThreeValue)
            ->withContext('long-format', ['code' => 'LONG'], [
                'code' => [new StringPattern('format', '/^[A-Z]+$/', 'LONG', 'long')],
            ])
            ->withFactor(Factor::string('code', 'コード', FactorSource::requestBody('/code'), 'ABC', [
                new StringLength('length', 1, 3),
            ]));

        $items = (new DerivationEngine())->derive($definition);
        self::assertCount(2, $items);
        self::assertSame(['ep:invalid', 'ep:valid'], array_column($items, 'position'));
    }

    #[Test]
    public function it_derives_string_length_bva_and_pattern_ep_as_separate_coverage_axes(): void
    {
        $definition = (new CreateOrderWithCouponDefinition())->provide();
        $items = (new DerivationEngine())->derive($definition);
        $couponItems = array_values(array_filter($items, static fn ($item): bool => $item->factorId === 'coupon-code'));
        $lengthItems = array_values(array_filter($couponItems, static fn ($item): bool => $item->constraintId === 'coupon-length'));
        $patternItems = array_values(array_filter($couponItems, static fn ($item): bool => $item->constraintId === 'coupon-pattern'));

        $derivedLengths = array_map(
            fn ($item): int => StringLength::characters($this->stringValue($item)),
            $lengthItems,
        );
        sort($derivedLengths);
        self::assertSame([7, 8, 9, 11, 12, 13], $derivedLengths);
        $patternValues = array_map(fn ($item): string => $this->stringValue($item), $patternItems);
        sort($patternValues);
        self::assertSame(['ABC-1234', 'ABCD1234'], $patternValues);
        self::assertSame(CoverageTechnique::BoundaryValueAnalysis, $lengthItems[0]->technique);
        self::assertSame(CoverageTechnique::EquivalencePartitioning, $patternItems[0]->technique);
        self::assertCount(21, $items, '9 existing + 6 length + 2 pattern + 2 required + 2 nullable coverage items.');

        foreach ($couponItems as $item) {
            self::assertSame(3, $item->inputs['quantity']);
            self::assertSame(500, $item->inputs['customer-points']);
        }

        $matrix = (new CoverageMatrixExporter())->export($definition, $items);
        self::assertStringContainsString('| クーポンコード | coupon-length |', $matrix);
        self::assertStringContainsString('| クーポンコード | coupon-pattern |', $matrix);
        self::assertStringContainsString('| ABCD1234 | ABC-1234 |', $matrix);

        $cases = (new TestCaseListExporter())->export($definition, $items);
        self::assertSame(18, substr_count($cases, '| TC-'), 'Four baseline-equivalent coverage items share one executable case.');
        self::assertStringContainsString('クーポンコード=ABCD1234 | 下限 / null以外 / 有効代表値 / 項目あり', $cases);
        self::assertStringContainsString('クーポンコード=null | null', $cases);
        self::assertStringContainsString('クーポンコード=項目なし | 項目なし', $cases);

        $testCases = (new TestCaseBuilder())->build($definition, $items);
        $baselineCase = array_values(array_filter($testCases, static fn ($case): bool => count(array_filter(
            $case->coverageItems,
            static fn ($item): bool => $item->factorId === 'coupon-code' && $item->value === 'ABCD1234',
        )) === 4))[0];
        self::assertCount(4, $baselineCase->coverageItems);
        $missingCase = array_values(array_filter($testCases, static fn ($case): bool => $case->coverageItems[0]->value instanceof MissingValue))[0];
        self::assertArrayNotHasKey('coupon-code', $missingCase->inputs);
        $nullCase = array_values(array_filter($testCases, static fn ($case): bool => array_key_exists('coupon-code', $case->inputs) && $case->inputs['coupon-code'] === null))[0];
        self::assertArrayHasKey('coupon-code', $nullCase->inputs);
    }

    #[Test]
    public function unicode_length_counts_characters_instead_of_bytes(): void
    {
        $definition = Definition::for(new Operation('unicode', 'POST', '/unicode'), BvaMode::ThreeValue)
            ->withContext('default', ['text' => 'あいう'])
            ->withFactor(Factor::string(
                'text',
                '文字列',
                FactorSource::requestBody('/text'),
                'あいう',
                [new StringLength('length', 2, 4, 'あ')],
            ));

        $items = (new DerivationEngine())->derive($definition);
        $lengths = array_values(array_unique(array_map(
            fn ($item): int => StringLength::characters($this->stringValue($item)),
            $items,
        )));
        sort($lengths);
        self::assertSame([1, 2, 3, 4, 5], $lengths);
    }

    #[Test]
    public function pattern_examples_are_validated_when_the_definition_is_built(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('validExample must match the pattern');

        new StringPattern('pattern', '/^[A-Z]+$/', 'invalid-1', 'also-invalid');
    }

    #[Test]
    public function missing_null_and_empty_string_have_distinct_presentations(): void
    {
        $formatter = new ValueFormatter();

        self::assertSame('項目なし', $formatter->format(MissingValue::value(), Locale::Japanese));
        self::assertSame('null', $formatter->format(null, Locale::Japanese));
        self::assertSame('空文字', $formatter->format('', Locale::Japanese));
    }

    private function stringValue(CoverageItem $item): string
    {
        self::assertIsString($item->value);
        return $item->value;
    }
}
