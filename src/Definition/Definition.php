<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class Definition
{
    /**
     * @param array<string, Context> $contexts
     * @param array<string, FactorDefinition> $factors
     */
    private function __construct(
        public Operation $operation,
        public BvaMode $bvaMode,
        public array $contexts = [],
        public array $factors = [],
    ) {}

    public static function for(Operation $operation, BvaMode $bvaMode): self
    {
        return new self($operation, $bvaMode);
    }

    /**
     * @param array<string, int|string|bool|list<int|string|bool>> $baselines Factor baseline overrides for this context
     * @param array<string, list<Constraint>> $constraintOverrides
     * @param array<string, string> $labels
     */
    public function withContext(
        string $id,
        array $baselines = [],
        array $constraintOverrides = [],
        array $labels = [],
        ?string $description = null,
    ): self
    {
        $contexts = $this->contexts;
        if (isset($contexts[$id])) {
            throw new \InvalidArgumentException("Duplicate context id: {$id}");
        }
        $contexts[$id] = new Context($id, $baselines, $constraintOverrides, $labels, $description);

        return new self($this->operation, $this->bvaMode, $contexts, $this->factors);
    }

    public function withFactor(FactorDefinition $factor): self
    {
        $factors = $this->factors;
        if (isset($factors[$factor->id])) {
            throw new \InvalidArgumentException("Duplicate factor id: {$factor->id}");
        }
        $factors[$factor->id] = $factor;

        return new self($this->operation, $this->bvaMode, $this->contexts, $factors);
    }

    /**
     * Returns every factor's effective baseline for a context.
     *
     * @return array<string, int|string|bool|list<int|string|bool>>
     */
    public function baselinesFor(Context $context): array
    {
        $baselines = [];
        foreach ($this->factors as $factor) {
            $baselines[$factor->id] = $context->baselines[$factor->id] ?? $factor->baseline;
        }
        ksort($baselines);
        return $baselines;
    }
}
