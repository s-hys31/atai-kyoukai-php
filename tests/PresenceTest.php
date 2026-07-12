<?php

declare(strict_types=1);

namespace AtaiKyoukai\Tests;

use AtaiKyoukai\Definition\BvaMode;
use AtaiKyoukai\Definition\Definition;
use AtaiKyoukai\Definition\Factor;
use AtaiKyoukai\Definition\FactorSource;
use AtaiKyoukai\Definition\MissingValue;
use AtaiKyoukai\Definition\Operation;
use AtaiKyoukai\Definition\StringLength;
use AtaiKyoukai\Derivation\DerivationEngine;
use AtaiKyoukai\Tests\Fixtures\CreateOrderWithCouponDefinition;
use AtaiKyoukai\Export\CanonicalJsonExporter;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PresenceTest extends TestCase
{
    #[Test]
    public function canonical_json_distinguishes_missing_from_null(): void
    {
        $definition = (new CreateOrderWithCouponDefinition())->provide();
        $items = (new DerivationEngine())->derive($definition);
        /** @var array{coverageItems: list<array{position: string, value: mixed, inputs: array<string, mixed>}>} $document */
        $document = json_decode((new CanonicalJsonExporter())->export($definition, $items), true, flags: JSON_THROW_ON_ERROR);

        $missing = array_values(array_filter($document['coverageItems'], static fn (array $item): bool => $item['position'] === 'ep:missing'))[0];
        $null = array_values(array_filter($document['coverageItems'], static fn (array $item): bool => $item['position'] === 'ep:null'))[0];

        self::assertSame(['kind' => 'missing'], $missing['value']);
        self::assertArrayNotHasKey('coupon-code', $missing['inputs']);
        self::assertNull($null['value']);
        self::assertArrayHasKey('coupon-code', $null['inputs']);
        self::assertNull($null['inputs']['coupon-code']);
    }

    #[Test]
    public function empty_string_remains_an_ordinary_string_length_boundary(): void
    {
        $definition = Definition::for(new Operation('empty', 'POST', '/empty'), BvaMode::ThreeValue)
            ->withContext('default', ['text' => 'A'])
            ->withFactor(Factor::string(
                'text',
                '文字列',
                FactorSource::requestBody('/text'),
                'A',
                [new StringLength('length', 1, 3)],
            ));

        $items = (new DerivationEngine())->derive($definition);
        $emptyItems = array_values(array_filter($items, static fn ($item): bool => $item->value === ''));

        self::assertCount(1, $emptyItems);
        self::assertNotInstanceOf(MissingValue::class, $emptyItems[0]->value);
        self::assertSame('lower:-1', $emptyItems[0]->position);
    }
}
