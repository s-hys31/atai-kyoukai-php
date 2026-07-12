<?php

declare(strict_types=1);

namespace AtaiKyoukai\Derivation;

final readonly class TestCase
{
    /**
     * @param array<string, int|string|bool|list<int|string|bool>|null> $inputs
     * @param list<CoverageItem> $coverageItems
     */
    public function __construct(
        public string $contextId,
        public array $inputs,
        public array $coverageItems,
    ) {}
}
