<?php

declare(strict_types=1);

namespace AtaiKyoukai\Derivation;

final readonly class DerivationResult
{
    /**
     * @param list<CoverageItem> $coverageItems
     * @param list<ExcludedCoverageItem> $exclusions
     */
    public function __construct(public array $coverageItems, public array $exclusions) {}
}
