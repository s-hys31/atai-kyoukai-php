<?php

declare(strict_types=1);

namespace AtaiKyoukai\Tests;

use AtaiKyoukai\Derivation\DerivationEngine;
use AtaiKyoukai\Examples\AllFactorsDefinition;
use AtaiKyoukai\Export\CanonicalJsonExporter;
use Opis\JsonSchema\Errors\ErrorFormatter;
use Opis\JsonSchema\Validator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CanonicalJsonSchemaTest extends TestCase
{
    #[Test]
    public function canonical_v3_output_conforms_to_the_published_schema(): void
    {
        $definition = (new AllFactorsDefinition())->provide();
        $document = json_decode((new CanonicalJsonExporter())->export($definition, (new DerivationEngine())->derive($definition)), flags: JSON_THROW_ON_ERROR);
        $schema = file_get_contents(__DIR__ . '/../schema/canonical-v3.schema.json'); self::assertNotFalse($schema);
        $decodedSchema = json_decode($schema, flags: JSON_THROW_ON_ERROR); self::assertIsObject($decodedSchema);
        $result = (new Validator())->validate($document, $decodedSchema);
        $error = $result->error();
        self::assertTrue($result->isValid(), $error === null ? '' : json_encode((new ErrorFormatter())->format($error), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    #[Test]
    public function schema_rejects_a_v2_document(): void
    {
        $schema = json_decode((string) file_get_contents(__DIR__ . '/../schema/canonical-v3.schema.json'), flags: JSON_THROW_ON_ERROR); self::assertIsObject($schema);
        self::assertFalse((new Validator())->validate((object) ['schemaVersion' => '2'], $schema)->isValid());
    }
}
