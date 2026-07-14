<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class Expectation
{
    public function __construct(
        public string $id,
        public Observable $observable,
        public ExpectationMatcher $matcher,
        public mixed $expected = null,
        public ?string $description = null,
        public ?string $specificationReference = null,
    ) {
        if ($id === '') { throw new \InvalidArgumentException('Expectation id cannot be empty.'); }
    }
}
