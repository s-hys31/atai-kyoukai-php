<?php

declare(strict_types=1);

namespace AtaiKyoukai\Tests;

use AtaiKyoukai\Derivation\DerivationEngine;
use AtaiKyoukai\Tests\Fixtures\CreateOrderDefinition;
use AtaiKyoukai\Export\CoverageMatrixExporter;
use AtaiKyoukai\Export\TestCaseListExporter;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PresentationContractTest extends TestCase
{
    #[Test]
    public function markdown_contracts_are_byte_for_byte_stable(): void
    {
        $definition = (new CreateOrderDefinition())->provide();
        $items = (new DerivationEngine())->derive($definition);

        self::assertSame('8d9b3ce70c9f18b3eb725d837c16768b1c06b7a5e2d4a98b53ec3565745f5ef9', hash('sha256', (new CoverageMatrixExporter())->export($definition, $items)));
        self::assertSame('7a14e848f825c6d1ba37f30b6d72e657c33b1ced6b56ac08064d1f51634dad64', hash('sha256', (new TestCaseListExporter())->export($definition, $items)));
    }
}
