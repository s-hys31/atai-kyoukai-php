<?php

declare(strict_types=1);

namespace AtaiKyoukai\Tests;

use AtaiKyoukai\Derivation\DerivationEngine;
use AtaiKyoukai\Export\CanonicalJsonExporter;
use AtaiKyoukai\Export\CoverageItemListExporter;
use AtaiKyoukai\Export\CoverageMatrixExporter;
use AtaiKyoukai\Export\StaticHtmlExporter;
use AtaiKyoukai\Export\TestCaseListExporter;
use AtaiKyoukai\Examples\AllFactorsDefinition;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ExportersTest extends TestCase
{
    #[Test]
    public function canonical_v2_is_deterministic_and_contains_concrete_fixtures(): void
    {
        $definition = (new AllFactorsDefinition())->provide();
        $result = (new DerivationEngine())->derive($definition);
        $exporter = new CanonicalJsonExporter();
        $first = $exporter->export($definition, $result);
        self::assertSame($first, $exporter->export($definition, $result));
        $document = json_decode($first, true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($document);
        /** @var array<string, mixed> $document */
        self::assertSame('3', $document['schemaVersion']);
        self::assertNotEmpty($document['databaseConstraints']);
        self::assertNotEmpty($document['exclusions']);
        self::assertIsArray($document['coverageItems']);
        $firstCoverageItem = $document['coverageItems'][0]; self::assertIsArray($firstCoverageItem);
        self::assertArrayHasKey('fixture', $firstCoverageItem);
        self::assertIsArray($document['testCases']);
        self::assertNotEmpty($document['testCases']);
    }

    #[Test]
    public function human_outputs_separate_matrix_coverage_items_and_test_cases(): void
    {
        $definition = (new AllFactorsDefinition())->provide();
        $result = (new DerivationEngine())->derive($definition);
        self::assertStringContainsString('所属区分', (new CoverageMatrixExporter())->export($definition, $result));
        self::assertStringContainsString('除外Coverage ID', (new CoverageItemListExporter())->export($definition, $result));
        self::assertStringContainsString('事前Fixture', (new TestCaseListExporter())->export($definition, $result));
        $html = (new StaticHtmlExporter())->export($definition, $result);
        self::assertStringContainsString('<!doctype html>', $html);
        self::assertStringContainsString('ID 38の顧客件数', $html);
    }
}
