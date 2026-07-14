<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class Definition
{
    /**
     * @param array<string, DataElement> $elements
     * @param array<string, CoverageDimension> $dimensions
     * @param array<string, Context> $contexts
     * @param array<string, DatabaseConstraint> $databaseConstraints
     */
    private function __construct(
        public Operation $operation,
        public BoundaryPolicy $boundaryPolicy,
        public array $elements = [],
        public array $dimensions = [],
        public array $contexts = [],
        public array $databaseConstraints = [],
    ) {}

    public static function for(Operation $operation, BoundaryPolicy $boundaryPolicy = BoundaryPolicy::ThreeValue): self { return new self($operation, $boundaryPolicy); }
    public function withElement(DataElement $element): self { $elements = $this->elements; if (isset($elements[$element->id])) { throw new \InvalidArgumentException("Duplicate element: {$element->id}"); } $elements[$element->id] = $element; return new self($this->operation, $this->boundaryPolicy, $elements, $this->dimensions, $this->contexts, $this->databaseConstraints); }
    public function withDimension(CoverageDimension $dimension): self { $dimensions = $this->dimensions; if (isset($dimensions[$dimension->id])) { throw new \InvalidArgumentException("Duplicate dimension: {$dimension->id}"); } $dimensions[$dimension->id] = $dimension; return new self($this->operation, $this->boundaryPolicy, $this->elements, $dimensions, $this->contexts, $this->databaseConstraints); }
    public function withContext(Context $context): self { $contexts = $this->contexts; if (isset($contexts[$context->id])) { throw new \InvalidArgumentException("Duplicate context: {$context->id}"); } $contexts[$context->id] = $context; return new self($this->operation, $this->boundaryPolicy, $this->elements, $this->dimensions, $contexts, $this->databaseConstraints); }
    public function withDatabaseConstraint(DatabaseConstraint $constraint): self { $constraints = $this->databaseConstraints; if (isset($constraints[$constraint->id])) { throw new \InvalidArgumentException("Duplicate database constraint: {$constraint->id}"); } $constraints[$constraint->id] = $constraint; return new self($this->operation, $this->boundaryPolicy, $this->elements, $this->dimensions, $this->contexts, $constraints); }

    /** @return array<string, mixed> */
    public function baselineFor(Context $context): array
    {
        $fixture = [];
        foreach ($this->elements as $element) { $fixture[$element->id] = $context->baselineOverrides[$element->id] ?? $element->baseline; }
        ksort($fixture);
        return $fixture;
    }
}
