<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class DataElement
{
    /** @param int|string|bool|list<mixed>|array<string, mixed>|null $baseline */
    private function __construct(
        public string $id,
        public string $name,
        public DataType $type,
        public Binding $binding,
        public int|string|bool|array|null $baseline,
    ) {
        if ($id === '' || $name === '') {
            throw new \InvalidArgumentException('Data element id and name cannot be empty.');
        }
    }

    public static function integer(string $id, string $name, Binding $binding, int $baseline): self { return new self($id, $name, DataType::Integer, $binding, $baseline); }
    public static function string(string $id, string $name, Binding $binding, string $baseline): self { return new self($id, $name, DataType::String, $binding, $baseline); }
    public static function boolean(string $id, string $name, Binding $binding, bool $baseline): self { return new self($id, $name, DataType::Boolean, $binding, $baseline); }
    public static function nullableString(string $id, string $name, Binding $binding, ?string $baseline): self { return new self($id, $name, DataType::String, $binding, $baseline); }
    public static function decimal(string $id, string $name, Binding $binding, string $baseline): self { return new self($id, $name, DataType::Decimal, $binding, $baseline); }
    public static function date(string $id, string $name, Binding $binding, string $baseline): self { return new self($id, $name, DataType::Date, $binding, $baseline); }
    public static function dateTime(string $id, string $name, Binding $binding, string $baseline): self { return new self($id, $name, DataType::DateTime, $binding, $baseline); }

    /** @param array<mixed> $baseline */
    public static function list(string $id, string $name, Binding $binding, array $baseline): self
    {
        if (!array_is_list($baseline)) {
            throw new \InvalidArgumentException('List baseline must be a list.');
        }
        return new self($id, $name, DataType::List, $binding, $baseline);
    }

    /** @param array<mixed> $baseline */
    public static function record(string $id, string $name, Binding $binding, array $baseline): self
    {
        if (array_is_list($baseline) && $baseline !== []) {
            throw new \InvalidArgumentException('Record baseline must be an associative array.');
        }
        /** @var array<string, mixed> $baseline */
        return new self($id, $name, DataType::Record, $binding, $baseline);
    }

    /** @param array<mixed> $baseline */
    public static function dataset(string $id, string $name, Binding $binding, array $baseline): self
    {
        if (!array_is_list($baseline) || !array_all($baseline, static fn (mixed $row): bool => is_array($row) && (array_is_list($row) === false || $row === []))) {
            throw new \InvalidArgumentException('Dataset baseline must be a list of records.');
        }
        /** @var list<array<string, mixed>> $baseline */
        return new self($id, $name, DataType::Dataset, $binding, $baseline);
    }
}
