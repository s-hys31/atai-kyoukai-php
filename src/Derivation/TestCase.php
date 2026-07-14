<?php

declare(strict_types=1);

namespace AtaiKyoukai\Derivation;

use AtaiKyoukai\Definition\Expectation;

final readonly class TestCase
{
    /**
     * @param array<string, mixed> $fixture
     * @param list<CoverageItem> $coverageItems
     * @param list<Expectation> $expectations
     */
    public function __construct(
        public string $contextId,
        public array $fixture,
        public array $coverageItems,
        public array $expectations = [],
    ) {}
}
