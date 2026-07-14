<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class ExpectationRule
{
    /** @param non-empty-list<Expectation> $expectations */
    public function __construct(public string $partitionId, public array $expectations)
    {
        if ($partitionId === '') { throw new \InvalidArgumentException('Expectation rule requires a partition and expectations.'); }
    }
}
