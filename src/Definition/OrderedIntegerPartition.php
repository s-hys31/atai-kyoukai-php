<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class OrderedIntegerPartition implements Constraint
{
    public Partition $lowerPartition;
    public Partition $upperPartition;

    public function __construct(
        public string $id,
        public int $boundary,
        Partition|string $lowerPartition,
        Partition|string $upperPartition,
    ) {
        if ($id === '' || $boundary === PHP_INT_MIN || $boundary === PHP_INT_MAX) {
            throw new \InvalidArgumentException('Ordered integer partition requires an id and room on both sides of its boundary.');
        }

        $this->lowerPartition = is_string($lowerPartition) ? new Partition($lowerPartition) : $lowerPartition;
        $this->upperPartition = is_string($upperPartition) ? new Partition($upperPartition) : $upperPartition;
    }

    public static function at(
        string $id,
        int $boundary,
        Partition|string $lowerPartition,
        Partition|string $upperPartition,
    ): self {
        return new self(
            $id,
            $boundary,
            $lowerPartition,
            $upperPartition,
        );
    }
}
