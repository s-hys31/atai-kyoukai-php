<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class Representative
{
    public function __construct(public string $id, public mixed $value)
    {
        if ($id === '') { throw new \InvalidArgumentException('Representative id cannot be empty.'); }
    }
}
