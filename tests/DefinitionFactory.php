<?php

declare(strict_types=1);

namespace AtaiKyoukai\Tests;

use AtaiKyoukai\Definition\AnalysisTechnique;
use AtaiKyoukai\Definition\Binding;
use AtaiKyoukai\Definition\BoundaryPolicy;
use AtaiKyoukai\Definition\Context;
use AtaiKyoukai\Definition\CoverageDimension;
use AtaiKyoukai\Definition\DataElement;
use AtaiKyoukai\Definition\Definition;
use AtaiKyoukai\Definition\IntegerDomain;
use AtaiKyoukai\Definition\Materializer;
use AtaiKyoukai\Definition\Operation;
use AtaiKyoukai\Definition\OrderedPartition;
use AtaiKyoukai\Definition\OrderedPartitions;
use AtaiKyoukai\Definition\Projection;

final class DefinitionFactory
{
    public static function acceptedRange(BoundaryPolicy $policy = BoundaryPolicy::ThreeValue): Definition
    {
        $domain = IntegerDomain::between(1, 10);
        return Definition::for(new Operation('login', 'POST', '/login'), $policy)
            ->withElement(DataElement::integer('attempts', '試行回数', Binding::requestBody('/attempts'), 3))
            ->withDimension(new CoverageDimension(
                'attempts-range', '許容試行回数', Projection::identity('attempts'), $domain,
                AnalysisTechnique::BoundaryValueAnalysis,
                OrderedPartitions::aroundAcceptedRange($domain, 3, 7),
                Materializer::assign('attempts'),
            ))
            ->withContext(Context::named('default', labels: ['ja' => '標準条件', 'en' => 'Default']));
    }

    /** @param non-empty-list<OrderedPartition> $partitions */
    public static function partitions(array $partitions): Definition
    {
        $domain = IntegerDomain::between(0, 10);
        return Definition::for(new Operation('partition-check', 'GET', '/check'))
            ->withElement(DataElement::integer('value', '値', Binding::requestQuery('value'), 5))
            ->withDimension(new CoverageDimension('value', '値', Projection::identity('value'), $domain, AnalysisTechnique::BoundaryValueAnalysis, $partitions, Materializer::assign('value')))
            ->withContext(Context::named('default'));
    }
}
