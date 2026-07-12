<?php

declare(strict_types=1);

namespace AtaiKyoukai\Tests;

use AtaiKyoukai\Definition\BvaMode;
use AtaiKyoukai\Definition\Definition;
use AtaiKyoukai\Definition\Factor;
use AtaiKyoukai\Definition\FactorSource;
use AtaiKyoukai\Definition\IntegerRange;
use AtaiKyoukai\Definition\Operation;
use AtaiKyoukai\Definition\StringLength;
use AtaiKyoukai\Validation\DefinitionValidator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class DefinitionValidatorTest extends TestCase
{
    #[Test]
    public function it_rejects_a_context_baseline_outside_the_valid_range(): void
    {
        $definition = Definition::for(new Operation('example', 'POST', '/example'), BvaMode::ThreeValue)
            ->withContext('default', ['quantity' => 0])
            ->withFactor(Factor::integer(
                'quantity',
                '注文数',
                FactorSource::requestBody('/quantity'),
                3,
                [new IntegerRange('range', 1, 5)],
            ));

        $diagnostics = (new DefinitionValidator())->validate($definition);
        self::assertCount(1, $diagnostics);
        self::assertSame('baseline.invalid', $diagnostics[0]->code);
    }

    #[Test]
    public function factor_baseline_is_used_when_context_has_no_override(): void
    {
        $definition = Definition::for(new Operation('example', 'POST', '/example'), BvaMode::ThreeValue)
            ->withContext('default')
            ->withFactor(Factor::integer('quantity', '注文数', FactorSource::requestBody('/quantity'), 3, [new IntegerRange('range', 1, 5)]));

        self::assertSame([], (new DefinitionValidator())->validate($definition));
        self::assertSame(['quantity' => 3], $definition->baselinesFor($definition->contexts['default']));
    }

    #[Test]
    public function it_reports_ids_that_could_make_stable_ids_ambiguous(): void
    {
        $definition = Definition::for(new Operation('bad:id', 'POST', '/example'), BvaMode::ThreeValue)
            ->withContext('default')
            ->withFactor(Factor::integer('quantity', '注文数', FactorSource::requestBody('/quantity'), 3, [new IntegerRange('range', 1, 5)]));

        self::assertContains('id.invalid', array_map(static fn ($diagnostic): string => $diagnostic->code, (new DefinitionValidator())->validate($definition)));
    }

    #[Test]
    public function it_reports_duplicate_and_incompatible_constraints(): void
    {
        $definition = Definition::for(new Operation('example', 'POST', '/example'), BvaMode::ThreeValue)
            ->withContext('default')
            ->withFactor(Factor::integer('quantity', '注文数', FactorSource::requestBody('/quantity'), 3, [
                new IntegerRange('same', 1, 5),
                new StringLength('same', 1, 5),
            ]));

        $codes = array_map(static fn ($diagnostic): string => $diagnostic->code, (new DefinitionValidator())->validate($definition));
        self::assertContains('constraint.duplicate', $codes);
        self::assertContains('constraint.type', $codes);
    }

    #[Test]
    public function it_reports_unknown_context_override_targets(): void
    {
        $definition = Definition::for(new Operation('example', 'POST', '/example'), BvaMode::ThreeValue)
            ->withContext('default', ['unknown' => 1], ['unknown' => [new IntegerRange('range', 1, 5)]])
            ->withFactor(Factor::integer('quantity', '注文数', FactorSource::requestBody('/quantity'), 3, [new IntegerRange('range', 1, 5)]));

        $codes = array_map(static fn ($diagnostic): string => $diagnostic->code, (new DefinitionValidator())->validate($definition));
        self::assertContains('baseline.factor_unknown', $codes);
        self::assertContains('constraint.factor_unknown', $codes);
    }
}
