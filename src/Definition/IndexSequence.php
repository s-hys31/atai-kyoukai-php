<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class IndexSequence
{
    public function __construct(public int|string $start, public int $step = 1) {}
    public function value(int $index): int|string { return is_int($this->start) ? $this->start + $index * $this->step : $this->start . $index; }
}
