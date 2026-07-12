<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

interface FactorDefinition
{
    public string $id { get; }
    public string $name { get; }
    public FactorSource $source { get; }
    /** @var int|string|bool|list<int|string|bool> */
    public int|string|bool|array $baseline { get; }

    /** @var list<Constraint> */
    public array $constraints { get; }
}
