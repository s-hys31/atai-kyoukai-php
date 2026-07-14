<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class MaterializedExample
{
    /** @param array<string, mixed> $changes */
    public function __construct(public mixed $target, public array $changes)
    {
        if ($changes === []) { throw new \InvalidArgumentException('Materialized example needs fixture changes.'); }
    }
}
