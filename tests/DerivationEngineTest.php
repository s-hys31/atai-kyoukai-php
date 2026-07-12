<?php

declare(strict_types=1);

namespace AtaiKyoukai\Tests;

use AtaiKyoukai\Derivation\DerivationEngine;
use AtaiKyoukai\Tests\Fixtures\CreateOrderDefinition;
use AtaiKyoukai\Export\CanonicalJsonExporter;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class DerivationEngineTest extends TestCase
{
    #[Test]
    public function it_derives_reviewed_three_value_boundaries_without_a_cartesian_product(): void
    {
        $definition = (new CreateOrderDefinition())->provide();
        $items = (new DerivationEngine())->derive($definition);

        self::assertSame([0, 1, 2, 4, 5, 6], $this->valuesFor($items, 'quantity'));
        self::assertSame([99, 100, 101], $this->valuesFor($items, 'customer-points'));
        self::assertCount(9, $items, '6 + 3 cases are expected, not 6 × 3 combinations.');

        foreach ($items as $item) {
            self::assertCount(2, $item->inputs);
            if ($item->factorId === 'quantity') {
                self::assertSame(500, $item->inputs['customer-points']);
            } else {
                self::assertSame(3, $item->inputs['quantity']);
            }
        }
    }

    #[Test]
    public function canonical_json_matches_the_reviewed_golden_file(): void
    {
        $definition = (new CreateOrderDefinition())->provide();
        $json = (new CanonicalJsonExporter())->export(
            $definition,
            (new DerivationEngine())->derive($definition),
        );

        $golden = file_get_contents(__DIR__ . '/Fixtures/create-order.golden.json');
        self::assertNotFalse($golden);
        self::assertSame(
            json_decode($golden, true, flags: JSON_THROW_ON_ERROR),
            json_decode($json, true, flags: JSON_THROW_ON_ERROR),
        );
        self::assertSame(
            $json,
            (new CanonicalJsonExporter())->export($definition, (new DerivationEngine())->derive($definition)),
            'Canonical output must be byte-for-byte reproducible.',
        );
    }

    /**
     * @param list<\AtaiKyoukai\Derivation\CoverageItem> $items
     * @return list<int>
     */
    private function valuesFor(array $items, string $factorId): array
    {
        $values = array_map(
            static function ($item): int {
                self::assertIsInt($item->value);
                return $item->value;
            },
            array_values(array_filter($items, static fn ($item): bool => $item->factorId === $factorId)),
        );
        sort($values);
        return $values;
    }
}
