<?php

declare(strict_types=1);

namespace AtaiKyoukai\Tests;

use AtaiKyoukai\Definition\AnalysisTechnique;
use AtaiKyoukai\Definition\Binding;
use AtaiKyoukai\Definition\Context;
use AtaiKyoukai\Definition\CoverageDimension;
use AtaiKyoukai\Definition\DataElement;
use AtaiKyoukai\Definition\Definition;
use AtaiKyoukai\Definition\IntegerDomain;
use AtaiKyoukai\Definition\Materializer;
use AtaiKyoukai\Definition\Operand;
use AtaiKyoukai\Definition\Operation;
use AtaiKyoukai\Definition\OrderedPartitions;
use AtaiKyoukai\Definition\Predicate;
use AtaiKyoukai\Definition\Projection;
use AtaiKyoukai\Definition\RecordTemplate;
use AtaiKyoukai\Derivation\DerivationEngine;
use AtaiKyoukai\Examples\AllFactorsDefinition;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class StructuredDataTest extends TestCase
{
    #[Test]
    public function database_rows_are_materialized_as_data_not_fetched_by_the_library(): void
    {
        $definition = (new AllFactorsDefinition())->provide();
        $result = (new DerivationEngine())->derive($definition);
        $items = array_values(array_filter($result->coverageItems, static fn ($item): bool => $item->dimensionId === 'customer-38-count'));
        $values = array_column($items, 'value'); sort($values);
        self::assertSame([0, 1], $values);
        foreach ($items as $item) {
            $rows = $item->fixture['customers']; self::assertIsArray($rows);
            $matching = array_filter($rows, static fn (mixed $row): bool => is_array($row) && ($row['id'] ?? null) === 38);
            self::assertIsInt($item->value); self::assertCount($item->value, $matching);
            self::assertContains(37, array_column($rows, 'id'));
            self::assertContains(39, array_column($rows, 'id'));
        }
        $accepted = array_values(array_filter($items, static fn ($item): bool => $item->value === 1))[0];
        self::assertSame('response-has-38', $accepted->expectations[0]->id);
        $excluded = array_values(array_filter($result->exclusions, static fn ($item): bool => $item->dimensionId === 'customer-38-count'));
        self::assertSame([2, 3], array_column($excluded, 'value'));
        self::assertSame('customers-pk', $excluded[0]->violations[0]->constraintId);
    }

    #[Test]
    public function the_same_projection_model_works_for_an_in_memory_list(): void
    {
        $domain = IntegerDomain::between(0, 3);
        $definition = Definition::for(new Operation('list', 'POST', '/list'))
            ->withElement(DataElement::list('values', '値一覧', Binding::requestBody('/values'), [1]))
            ->withDimension(new CoverageDimension('count', '件数', Projection::count('values'), $domain, AnalysisTechnique::BoundaryValueAnalysis, OrderedPartitions::aroundAcceptedRange($domain, 1, 2), Materializer::listCount('values', 9)))
            ->withContext(Context::named('default'));
        $items = (new DerivationEngine())->derive($definition)->coverageItems;
        foreach ($items as $item) { self::assertIsInt($item->value); self::assertIsArray($item->fixture['values']); self::assertCount($item->value, $item->fixture['values']); }
    }

    #[Test]
    public function a_linear_relation_can_be_solved_for_one_fixture_element(): void
    {
        $domain = IntegerDomain::between(0, 20);
        $definition = Definition::for(new Operation('stock', 'POST', '/orders'))
            ->withElement(DataElement::integer('stock', '在庫', Binding::database('stocks.quantity'), 10))
            ->withElement(DataElement::integer('quantity', '注文数', Binding::requestBody('/quantity'), 5))
            ->withDimension(new CoverageDimension('remaining', '残数', Projection::subtract(Projection::reference('stock'), Projection::reference('quantity')), $domain, AnalysisTechnique::BoundaryValueAnalysis, OrderedPartitions::aroundAcceptedRange($domain, 0, 20), Materializer::solveLinear('quantity')))
            ->withContext(Context::named('default'));
        $items = (new DerivationEngine())->derive($definition)->coverageItems;
        foreach ($items as $item) { $stock = $item->fixture['stock']; $quantity = $item->fixture['quantity']; self::assertIsInt($stock); self::assertIsInt($quantity); self::assertSame($item->value, $stock - $quantity); }
    }
}
