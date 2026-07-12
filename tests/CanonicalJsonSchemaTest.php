<?php

declare(strict_types=1);

namespace AtaiKyoukai\Tests;

use AtaiKyoukai\Definition\BooleanValues;
use AtaiKyoukai\Definition\BvaMode;
use AtaiKyoukai\Definition\CollectionSize;
use AtaiKyoukai\Definition\DateRange;
use AtaiKyoukai\Definition\DateTimeRange;
use AtaiKyoukai\Definition\Decimal;
use AtaiKyoukai\Definition\DecimalRange;
use AtaiKyoukai\Definition\Definition;
use AtaiKyoukai\Definition\EnumValues;
use AtaiKyoukai\Definition\Factor;
use AtaiKyoukai\Definition\FactorSource;
use AtaiKyoukai\Definition\Operation;
use AtaiKyoukai\Definition\Required;
use AtaiKyoukai\Derivation\DerivationEngine;
use AtaiKyoukai\Export\CanonicalJsonExporter;
use AtaiKyoukai\Tests\Fixtures\CreateOrderDefinition;
use Opis\JsonSchema\Validator;
use Opis\JsonSchema\Errors\ErrorFormatter;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CanonicalJsonSchemaTest extends TestCase
{
    #[Test]
    public function canonical_output_conforms_to_the_published_schema(): void
    {
        $document = $this->document();
        $schema = $this->schema();

        self::assertTrue((new Validator())->validate($document, $schema)->isValid());
    }

    #[Test]
    public function schema_rejects_an_unknown_technique(): void
    {
        $definition = (new CreateOrderDefinition())->provide();
        $json = (new CanonicalJsonExporter())->export($definition, (new DerivationEngine())->derive($definition));
        $invalidJson = preg_replace('/"technique": "(?:BVA|EP)"/', '"technique": "unknown"', $json, 1);
        self::assertNotNull($invalidJson);
        $document = json_decode($invalidJson, flags: JSON_THROW_ON_ERROR);
        self::assertIsObject($document);
        $schema = $this->schema();

        self::assertFalse((new Validator())->validate($document, $schema)->isValid());
    }

    #[Test]
    public function every_supported_canonical_value_representation_conforms_to_the_schema(): void
    {
        $definition = Definition::for(new Operation('all-types', 'POST', '/values'), BvaMode::TwoValue)
            ->withContext('default')
            ->withFactor(Factor::decimal('price', '価格', FactorSource::requestBody('/price'), '1.00', [
                new DecimalRange('range', new Decimal('0.00', 2), new Decimal('2.00', 2), new Decimal('0.01', 2)),
            ]))
            ->withFactor(Factor::date('date', '日付', FactorSource::clock('today'), '2026-07-13', [
                new DateRange('range', '2026-07-01', '2026-07-31'),
            ]))
            ->withFactor(Factor::dateTime('datetime', '日時', FactorSource::clock('now'), '2026-07-13T12:00:00Z', [
                new DateTimeRange('range', '2026-07-13T00:00:00Z', '2026-07-14T00:00:00Z'),
            ]))
            ->withFactor(Factor::collection('items', '明細', FactorSource::requestBody('/items'), ['A'], [
                new CollectionSize('size', 0, 2),
            ]))
            ->withFactor(Factor::enum('rank', 'ランク', FactorSource::identity('rank'), 'standard', [
                new EnumValues('values', ['standard', 'gold'], 'unknown'),
            ]))
            ->withFactor(Factor::boolean('enabled', '有効', FactorSource::config('enabled'), true, [
                new BooleanValues('values'),
            ]))
            ->withFactor(Factor::string('optional', '任意値', FactorSource::requestQuery('optional'), 'value', [
                new Required('presence', false),
            ]));

        $document = json_decode(
            (new CanonicalJsonExporter())->export($definition, (new DerivationEngine())->derive($definition)),
            flags: JSON_THROW_ON_ERROR,
        );
        self::assertIsObject($document);
        $result = (new Validator())->validate($document, $this->schema());
        $error = $result->error();
        self::assertTrue(
            $result->isValid(),
            $error === null ? '' : json_encode((new ErrorFormatter())->format($error), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        );
    }

    private function document(): object
    {
        $definition = (new CreateOrderDefinition())->provide();
        $document = json_decode(
            (new CanonicalJsonExporter())->export($definition, (new DerivationEngine())->derive($definition)),
            flags: JSON_THROW_ON_ERROR,
        );
        self::assertIsObject($document);
        return $document;
    }

    private function schema(): object
    {
        $schema = file_get_contents(__DIR__ . '/../schema/canonical-v1.schema.json');
        self::assertNotFalse($schema);
        $decoded = json_decode($schema, flags: JSON_THROW_ON_ERROR);
        self::assertIsObject($decoded);
        return $decoded;
    }
}
