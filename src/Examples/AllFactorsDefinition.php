<?php

declare(strict_types=1);

namespace AtaiKyoukai\Examples;

use AtaiKyoukai\Definition\AnalysisTechnique;
use AtaiKyoukai\Definition\Binding;
use AtaiKyoukai\Definition\Context;
use AtaiKyoukai\Definition\CoverageDimension;
use AtaiKyoukai\Definition\DataElement;
use AtaiKyoukai\Definition\DatabaseConstraint;
use AtaiKyoukai\Definition\Definition;
use AtaiKyoukai\Definition\DefinitionProvider;
use AtaiKyoukai\Definition\EquivalencePartition;
use AtaiKyoukai\Definition\Expectation;
use AtaiKyoukai\Definition\ExpectationMatcher;
use AtaiKyoukai\Definition\ExpectationRule;
use AtaiKyoukai\Definition\FiniteDomain;
use AtaiKyoukai\Definition\IntegerDomain;
use AtaiKyoukai\Definition\MaterializedExample;
use AtaiKyoukai\Definition\Materializer;
use AtaiKyoukai\Definition\Observable;
use AtaiKyoukai\Definition\Operand;
use AtaiKyoukai\Definition\Operation;
use AtaiKyoukai\Definition\OrderedPartitions;
use AtaiKyoukai\Definition\Predicate;
use AtaiKyoukai\Definition\Projection;
use AtaiKyoukai\Definition\RecordTemplate;
use AtaiKyoukai\Definition\Representative;

/** A runnable example covering request values and a database-derived dataset. */
final class AllFactorsDefinition implements DefinitionProvider
{
    public function provide(): Definition
    {
        $ageDomain = IntegerDomain::between(0, 120);
        $lengthDomain = IntegerDomain::between(0, 20);
        $countDomain = IntegerDomain::between(0, 3);

        return Definition::for(new Operation('show-customer', 'GET', '/customers'))
            ->withElement(DataElement::integer('age', '年齢', Binding::requestQuery('age'), 20))
            ->withElement(DataElement::string('keyword', '検索語', Binding::requestQuery('keyword'), 'alice'))
            ->withElement(DataElement::dataset('customers', '顧客テーブル', Binding::database('customers'), [
                ['id' => 37, 'name' => 'before'],
                ['id' => 38, 'name' => 'target'],
                ['id' => 39, 'name' => 'after'],
            ]))
            ->withDatabaseConstraint(DatabaseConstraint::primaryKey('customers-pk', 'customers', ['id']))
            ->withDimension(new CoverageDimension(
                'age-range',
                '年齢の受付範囲',
                Projection::identity('age'),
                $ageDomain,
                AnalysisTechnique::BoundaryValueAnalysis,
                OrderedPartitions::aroundAcceptedRange($ageDomain, 18, 99),
                Materializer::assign('age'),
            ))
            ->withDimension(new CoverageDimension(
                'keyword-length',
                '検索語の文字数',
                Projection::length('keyword'),
                $lengthDomain,
                AnalysisTechnique::BoundaryValueAnalysis,
                OrderedPartitions::aroundAcceptedRange($lengthDomain, 1, 10),
                Materializer::stringLength('keyword'),
            ))
            ->withDimension(new CoverageDimension(
                'customer-38-count',
                'ID 38の顧客件数',
                Projection::filteredCount('customers', Predicate::equals(Operand::field('id'), Operand::literal(38))),
                $countDomain,
                AnalysisTechnique::BoundaryValueAnalysis,
                OrderedPartitions::aroundAcceptedRange($countDomain, 1, 1),
                Materializer::filteredCount(
                    'customers',
                    new RecordTemplate(['id' => 38, 'name' => 'target']),
                    [new RecordTemplate(['id' => 37, 'name' => 'distractor']), new RecordTemplate(['id' => 39, 'name' => 'distractor'])],
                ),
                [new ExpectationRule('accepted', [new Expectation('response-has-38', Observable::responseBody('/customers'), ExpectationMatcher::Contains, ['id' => 38], 'ID 38の顧客を表示する', 'CUSTOMER-SEARCH-38')])],
            ))
            ->withDimension(new CoverageDimension(
                'keyword-shape',
                '検索語の形式',
                Projection::matchesPattern('keyword', '/^[a-z]+$/D'),
                new FiniteDomain([true, false]),
                AnalysisTechnique::EquivalencePartitioning,
                [
                    EquivalencePartition::values('valid', [true], [new Representative('lowercase', true)], ['ja' => '英小文字のみ', 'en' => 'Lowercase']),
                    EquivalencePartition::values('invalid', [false], [new Representative('contains-symbol', false)], ['ja' => '形式不正', 'en' => 'Invalid']),
                ],
                Materializer::examples([
                    new MaterializedExample(true, ['keyword' => 'alice']),
                    new MaterializedExample(false, ['keyword' => 'alice!']),
                ]),
            ))
            ->withContext(Context::named('default', labels: ['ja' => '標準条件', 'en' => 'Default']));
    }
}
