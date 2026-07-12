<?php

declare(strict_types=1);

namespace AtaiKyoukai\Tests;

use AtaiKyoukai\Definition\BooleanValues;
use AtaiKyoukai\Definition\CollectionSize;
use AtaiKyoukai\Definition\DateRange;
use AtaiKyoukai\Definition\DateTimeRange;
use AtaiKyoukai\Definition\Decimal;
use AtaiKyoukai\Definition\DecimalRange;
use AtaiKyoukai\Definition\EnumValues;
use AtaiKyoukai\Definition\Factor;
use AtaiKyoukai\Definition\FactorSource;
use AtaiKyoukai\Definition\UniqueItems;
use AtaiKyoukai\Derivation\CoverageTechnique;
use AtaiKyoukai\Derivation\DerivationEngine;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use AtaiKyoukai\Tests\Fixtures\MemberRank;

final class AdvancedFactorDerivationTest extends TestCase
{
    #[Test]
    public function decimal_rejects_values_outside_the_exact_platform_range(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Decimal((string) PHP_INT_MAX . '0', 0);
    }

    #[Test]
    public function datetime_accepts_the_rfc3339_utc_designator(): void
    {
        self::assertSame(
            '2026-07-13T00:00:00+00:00',
            DateTimeRange::canonical(DateTimeRange::parse('2026-07-13T00:00:00Z')),
        );
    }


    #[Test]
    public function decimal_boundaries_are_exact_and_do_not_use_float(): void
    {
        $definition = DefinitionFactory::single(
            Factor::decimal('price', '価格', FactorSource::requestBody('/price'), '5.00', [
                new DecimalRange('price-range', new Decimal('0.01', 2), new Decimal('9.99', 2), new Decimal('0.01', 2)),
            ]),
        );

        self::assertSame(['0.00', '0.01', '0.02', '9.98', '9.99', '10.00'], $this->sortedValues($definition));
    }

    #[Test]
    public function exclusive_decimal_boundary_is_classified_correctly(): void
    {
        $definition = DefinitionFactory::single(
            Factor::decimal('rate', '割合', FactorSource::requestBody('/rate'), '0.50', [
                new DecimalRange('rate-range', new Decimal('0.00', 2), new Decimal('1.00', 2), new Decimal('0.01', 2), true, true),
            ]),
        );
        $items = (new DerivationEngine())->derive($definition);
        $byValue = [];
        foreach ($items as $item) {
            self::assertIsString($item->value);
            $byValue[$item->value] = $item->partition->id;
        }
        self::assertSame('invalid', $byValue['0.00']);
        self::assertSame('valid', $byValue['0.01']);
        self::assertSame('invalid', $byValue['1.00']);
    }

    #[Test]
    public function date_and_datetime_use_explicit_smallest_units(): void
    {
        $date = DefinitionFactory::single(Factor::date('date', '申込日', FactorSource::requestBody('/date'), '2026-07-15', [
            new DateRange('period', '2026-07-01', '2026-07-31'),
        ]));
        self::assertSame(['2026-06-30', '2026-07-01', '2026-07-02', '2026-07-30', '2026-07-31', '2026-08-01'], $this->sortedValues($date));

        $dateTime = DefinitionFactory::single(Factor::dateTime('time', '締切時刻', FactorSource::requestBody('/time'), '2026-07-01T12:00:30+09:00', [
            new DateTimeRange('window', '2026-07-01T12:00:00+09:00', '2026-07-01T12:01:00+09:00', 1),
        ]));
        self::assertSame([
            '2026-07-01T11:59:59+09:00', '2026-07-01T12:00:00+09:00', '2026-07-01T12:00:01+09:00',
            '2026-07-01T12:00:59+09:00', '2026-07-01T12:01:00+09:00', '2026-07-01T12:01:01+09:00',
        ], $this->sortedValues($dateTime));
    }

    #[Test]
    public function exclusive_date_boundaries_are_invalid(): void
    {
        $date = DefinitionFactory::single(Factor::date('date', '日付', FactorSource::requestBody('/date'), '2026-07-15', [
            new DateRange('exclusive', '2026-07-01', '2026-07-31', true, true),
        ]));
        $items = (new DerivationEngine())->derive($date);
        $byValue = [];
        foreach ($items as $item) {
            self::assertIsString($item->value);
            $byValue[$item->value] = $item->partition->id;
        }
        self::assertSame('invalid', $byValue['2026-07-01']);
        self::assertSame('valid', $byValue['2026-07-02']);
        self::assertSame('invalid', $byValue['2026-07-31']);
    }

    #[Test]
    public function collection_size_and_uniqueness_are_separate_axes(): void
    {
        $definition = DefinitionFactory::single(Factor::collection('items', '明細', FactorSource::requestBody('/items'), ['A', 'B'], [
            new CollectionSize('item-count', 1, 3, 'X'),
            new UniqueItems('item-unique', ['A', 'B'], ['A', 'A']),
        ]));
        $items = (new DerivationEngine())->derive($definition);

        self::assertCount(8, $items, 'Six size coverage positions and two uniqueness partitions.');
        self::assertCount(6, array_filter($items, static fn ($item): bool => $item->constraintId === 'item-count'));
        self::assertSame(CoverageTechnique::EquivalencePartitioning, array_values(array_filter($items, static fn ($item): bool => $item->constraintId === 'item-unique'))[0]->technique);
    }

    #[Test]
    public function enum_and_boolean_cover_finite_partitions_without_combinations(): void
    {
        $enum = DefinitionFactory::single(Factor::enum('rank', '会員ランク', FactorSource::requestBody('/rank'), 'standard', [
            new EnumValues('rank-values', ['standard', 'gold', 'platinum'], 'unknown'),
        ]));
        self::assertSame(['gold', 'platinum', 'standard', 'unknown'], $this->sortedValues($enum));

        $boolean = DefinitionFactory::single(Factor::boolean('enabled', '有効', FactorSource::requestBody('/enabled'), true, [new BooleanValues('boolean-values')]));
        $values = array_map(static fn ($item): mixed => $item->value, (new DerivationEngine())->derive($boolean));
        self::assertSame([false, true], $values);

        $backedEnum = DefinitionFactory::single(Factor::backedEnum(
            'rank',
            'ランク',
            FactorSource::requestBody('/rank'),
            MemberRank::Standard,
            [MemberRank::Standard, MemberRank::Gold],
            'unknown',
        ));
        self::assertSame(['gold', 'standard', 'unknown'], $this->sortedValues($backedEnum));
    }

    /** @return list<string> */
    private function sortedValues(\AtaiKyoukai\Definition\Definition $definition): array
    {
        $values = array_map(static function ($item): string {
            self::assertIsString($item->value);
            return $item->value;
        }, (new DerivationEngine())->derive($definition));
        sort($values);
        return $values;
    }
}
