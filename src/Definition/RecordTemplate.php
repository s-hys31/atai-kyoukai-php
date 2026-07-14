<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class RecordTemplate
{
    /** @param array<string, mixed> $fields */
    public function __construct(public array $fields)
    {
        if ($fields === []) { throw new \InvalidArgumentException('Record template needs named fields.'); }
    }

    /**
     * @param array<string, mixed> $fixture
     * @return array<string, mixed>
     */
    public function render(int $index, array $fixture): array
    {
        $record = [];
        foreach ($this->fields as $field => $value) {
            $record[$field] = match (true) {
                $value instanceof IndexSequence => $value->value($index),
                $value instanceof ElementValue => $fixture[$value->elementId] ?? throw new \DomainException("Template refers to missing element {$value->elementId}"),
                default => $value,
            };
        }
        ksort($record);
        return $record;
    }
}
