<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

interface PartitionDefinition
{
    public string $id { get; }
    /** @var array<string, string> */
    public array $labels { get; }
}
