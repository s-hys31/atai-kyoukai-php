<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class MissingValue
{
    private function __construct() {}

    public static function value(): self
    {
        return new self();
    }
}
