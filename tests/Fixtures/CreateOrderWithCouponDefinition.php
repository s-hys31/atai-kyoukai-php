<?php

declare(strict_types=1);

namespace AtaiKyoukai\Tests\Fixtures;

use AtaiKyoukai\Definition\BvaMode;
use AtaiKyoukai\Definition\Definition;
use AtaiKyoukai\Definition\DefinitionProvider;
use AtaiKyoukai\Definition\Factor;
use AtaiKyoukai\Definition\FactorSource;
use AtaiKyoukai\Definition\IntegerRange;
use AtaiKyoukai\Definition\Nullable;
use AtaiKyoukai\Definition\Operation;
use AtaiKyoukai\Definition\OrderedIntegerPartition;
use AtaiKyoukai\Definition\Partition;
use AtaiKyoukai\Definition\Required;
use AtaiKyoukai\Definition\StringLength;
use AtaiKyoukai\Definition\StringPattern;

final class CreateOrderWithCouponDefinition implements DefinitionProvider
{
    public function provide(): Definition
    {
        return Definition::for(new Operation('create-order-with-coupon', 'POST', '/orders'), BvaMode::ThreeValue)
            ->withContext('standard-member', [
                'quantity' => 3,
                'customer-points' => 500,
                'coupon-code' => 'ABCD1234',
            ])
            ->withFactor(Factor::integer(
                'quantity',
                '注文数',
                FactorSource::requestBody('/quantity'),
                3,
                [new IntegerRange('quantity-range', 1, 5)],
            ))
            ->withFactor(Factor::integer(
                'customer-points',
                '顧客保有ポイント',
                FactorSource::database('db.customer.points'),
                500,
                [OrderedIntegerPartition::at(
                    'points-state',
                    100,
                    new Partition('insufficient', ['ja' => 'ポイント不足', 'en' => 'Insufficient points']),
                    new Partition('sufficient', ['ja' => 'ポイント充足', 'en' => 'Sufficient points']),
                )],
            ))
            ->withFactor(Factor::string(
                'coupon-code',
                'クーポンコード',
                FactorSource::requestBody('/couponCode'),
                'ABCD1234',
                [
                    new StringLength('coupon-length', 8, 12),
                    new StringPattern('coupon-pattern', '/^[A-Z0-9]+$/', 'ABCD1234', 'ABC-1234'),
                    new Required('coupon-required'),
                    new Nullable('coupon-nullable', false),
                ],
            ));
    }
}
