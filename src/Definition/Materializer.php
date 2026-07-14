<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class Materializer
{
    /**
     * @param list<MaterializedExample> $examples
     * @param list<RecordTemplate> $distractors
     */
    private function __construct(
        public string $kind,
        public ?string $elementId = null,
        public mixed $fillValue = null,
        public array $examples = [],
        public ?RecordTemplate $matchingTemplate = null,
        public array $distractors = [],
        public ?string $solveFor = null,
    ) {}

    public static function assign(string $elementId): self { return new self('assign', $elementId); }
    public static function stringLength(string $elementId, string $fillCharacter = 'x'): self { return new self('string-length', $elementId, $fillCharacter); }
    public static function listCount(string $elementId, mixed $fillValue = 'item'): self { return new self('list-count', $elementId, $fillValue); }
    /** @param non-empty-list<MaterializedExample> $examples */
    public static function examples(array $examples): self { return new self('examples', examples: $examples); }
    /** @param list<RecordTemplate> $distractors */
    public static function filteredCount(string $elementId, RecordTemplate $matchingTemplate, array $distractors = []): self { return new self('filtered-count', $elementId, matchingTemplate: $matchingTemplate, distractors: $distractors); }
    public static function solveLinear(string $elementId): self { return new self('solve-linear', solveFor: $elementId); }

    /**
     * @param array<string, mixed> $baseline
     * @return array<string, mixed>
     */
    public function materialize(array $baseline, mixed $target, Projection $projection): array
    {
        $fixture = $baseline;
        match ($this->kind) {
            'assign' => $fixture[$this->requiredElement()] = $target,
            'string-length' => $fixture[$this->requiredElement()] = $this->resizeString($baseline, $target),
            'list-count' => $fixture[$this->requiredElement()] = $this->resizeList($baseline, $target),
            'examples' => $fixture = $this->example($baseline, $target),
            'filtered-count' => $fixture[$this->requiredElement()] = $this->rows($baseline, $target),
            'solve-linear' => $fixture[$this->requiredSolveFor()] = $this->solve($baseline, $target, $projection),
            default => throw new \LogicException("Unknown materializer: {$this->kind}"),
        };
        ksort($fixture);
        return $fixture;
    }

    private function requiredElement(): string { return $this->elementId ?? throw new \LogicException('Materializer requires an element id.'); }
    private function requiredSolveFor(): string { return $this->solveFor ?? throw new \LogicException('Linear materializer requires solveFor.'); }
    /** @param array<string, mixed> $baseline */
    private function resizeString(array $baseline, mixed $target): string
    {
        if (!is_int($target) || $target < 0 || !is_string($baseline[$this->requiredElement()] ?? null) || !is_string($this->fillValue)) { throw new \DomainException('String length materialization requires a non-negative integer target.'); }
        preg_match_all('/./us', $baseline[$this->requiredElement()], $matches);
        $characters = array_slice($matches[0], 0, $target);
        while (count($characters) < $target) { $characters[] = $this->fillValue; }
        return implode('', $characters);
    }
    /**
     * @param array<string, mixed> $baseline
     * @return list<mixed>
     */
    private function resizeList(array $baseline, mixed $target): array
    {
        if (!is_int($target) || $target < 0 || !is_array($baseline[$this->requiredElement()] ?? null) || !array_is_list($baseline[$this->requiredElement()])) { throw new \DomainException('List count materialization requires a non-negative integer target.'); }
        $values = array_slice($baseline[$this->requiredElement()], 0, $target);
        while (count($values) < $target) { $values[] = $this->fillValue instanceof IndexSequence ? $this->fillValue->value(count($values)) : $this->fillValue; }
        return $values;
    }
    /**
     * @param array<string, mixed> $baseline
     * @return array<string, mixed>
     */
    private function example(array $baseline, mixed $target): array
    {
        foreach ($this->examples as $example) {
            if ($example->target === $target) {
                $fixture = $baseline;
                foreach ($example->changes as $elementId => $value) {
                    if ($value instanceof MissingValue) { unset($fixture[$elementId]); }
                    else { $fixture[$elementId] = $value; }
                }
                return $fixture;
            }
        }
        throw new \DomainException('No materialized example exists for the target value.');
    }
    /**
     * @param array<string, mixed> $baseline
     * @return list<array<string, mixed>>
     */
    private function rows(array $baseline, mixed $target): array
    {
        if (!is_int($target) || $target < 0) { throw new \DomainException('Filtered count materialization requires a non-negative integer target.'); }
        $template = $this->matchingTemplate ?? throw new \LogicException('Matching row template is required.');
        $rows = [];
        for ($index = 0; $index < $target; $index++) { $rows[] = $template->render($index, $baseline); }
        foreach ($this->distractors as $index => $distractor) { $rows[] = $distractor->render($index, $baseline); }
        return $rows;
    }
    /** @param array<string, mixed> $baseline */
    private function solve(array $baseline, mixed $target, Projection $projection): int
    {
        if (!is_int($target)) { throw new \DomainException('Linear materialization target must be integer.'); }
        [$coefficient, $constant] = $projection->linearForm($this->requiredSolveFor(), $baseline);
        if ($coefficient === 0 || ($target - $constant) % $coefficient !== 0) { throw new \DomainException('Linear projection cannot be solved exactly for the selected element.'); }
        return intdiv($target - $constant, $coefficient);
    }
}
