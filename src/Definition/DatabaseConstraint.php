<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class DatabaseConstraint
{
    /**
     * @param list<string> $fields
     * @param list<string> $referencedFields
     */
    private function __construct(
        public string $id,
        public string $kind,
        public string $elementId,
        public array $fields,
        public ?string $referencedElementId = null,
        public array $referencedFields = [],
        public ?Predicate $predicate = null,
        public bool $nullsDistinct = true,
    ) {
        if ($id === '' || $elementId === '' || ($kind !== 'check' && $fields === []) || in_array('', $fields, true) || count($fields) !== count(array_unique($fields))) {
            throw new \InvalidArgumentException('Database constraint requires an id, an element, and unique non-empty fields.');
        }
    }

    /** @param non-empty-list<string> $fields */
    public static function primaryKey(string $id, string $elementId, array $fields): self { return new self($id, 'primary-key', $elementId, $fields, nullsDistinct: false); }
    /** @param non-empty-list<string> $fields */
    public static function unique(string $id, string $elementId, array $fields, bool $nullsDistinct = true): self { return new self($id, 'unique', $elementId, $fields, nullsDistinct: $nullsDistinct); }
    /** @param non-empty-list<string> $fields */
    public static function notNull(string $id, string $elementId, array $fields): self { return new self($id, 'not-null', $elementId, $fields); }
    /**
     * @param non-empty-list<string> $fields
     * @param non-empty-list<string> $referencedFields
     */
    public static function foreignKey(string $id, string $elementId, array $fields, string $referencedElementId, array $referencedFields): self
    {
        if ($referencedElementId === '' || in_array('', $referencedFields, true) || count($referencedFields) !== count(array_unique($referencedFields)) || count($fields) !== count($referencedFields)) {
            throw new \InvalidArgumentException('Foreign key fields must be non-empty and have the same arity.');
        }
        return new self($id, 'foreign-key', $elementId, $fields, $referencedElementId, $referencedFields);
    }
    public static function check(string $id, string $elementId, Predicate $predicate): self { return new self($id, 'check', $elementId, [], predicate: $predicate); }

    /** @return list<string> */
    public function referencedElements(): array
    {
        $ids = [$this->elementId];
        if ($this->referencedElementId !== null) { $ids[] = $this->referencedElementId; }
        return $ids;
    }
}
