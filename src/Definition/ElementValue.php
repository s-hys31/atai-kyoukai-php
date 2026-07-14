<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class ElementValue
{
    public function __construct(public string $elementId)
    {
        if ($elementId === '') { throw new \InvalidArgumentException('Element reference cannot be empty.'); }
    }
}
