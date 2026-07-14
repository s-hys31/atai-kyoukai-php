<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

interface Domain
{
    public function type(): string;
    public function ordered(): bool;
    public function contains(mixed $value): bool;
    public function compare(mixed $left, mixed $right): int;
    public function predecessor(mixed $value): mixed;
    public function successor(mixed $value): mixed;
    public function minimum(): mixed;
    public function maximum(): mixed;
    public function canonical(mixed $value): string;
}
