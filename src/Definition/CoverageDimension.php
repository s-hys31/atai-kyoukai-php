<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class CoverageDimension
{
    /**
     * @param non-empty-list<PartitionDefinition> $partitions
     * @param list<ExpectationRule> $expectationRules
     * @param list<string> $contextIds Empty means every context.
     */
    public function __construct(
        public string $id,
        public string $name,
        public Projection $projection,
        public Domain $domain,
        public AnalysisTechnique $technique,
        public array $partitions,
        public Materializer $materializer,
        public array $expectationRules = [],
        public array $contextIds = [],
    ) {
        if ($id === '' || $name === '') { throw new \InvalidArgumentException('Coverage dimension requires id, name, and partitions.'); }
    }

    public function appliesTo(string $contextId): bool { return $this->contextIds === [] || in_array($contextId, $this->contextIds, true); }

    /** @return list<Expectation> */
    public function expectationsFor(string $partitionId): array
    {
        $expectations = [];
        foreach ($this->expectationRules as $rule) { if ($rule->partitionId === $partitionId) { $expectations = [...$expectations, ...$rule->expectations]; } }
        return $expectations;
    }
}
