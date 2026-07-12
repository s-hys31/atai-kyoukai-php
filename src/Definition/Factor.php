<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final class Factor
{
    /** @param list<Constraint> $constraints */
    public static function integer(
        string $id,
        string $name,
        FactorSource $source,
        int $baseline,
        array $constraints,
    ): IntegerFactor {
        return new IntegerFactor($id, $name, $source, $baseline, $constraints);
    }

    /** @param list<StringLength|StringPattern|Required|Nullable> $constraints */
    public static function string(
        string $id,
        string $name,
        FactorSource $source,
        string $baseline,
        array $constraints,
    ): StringFactor {
        return new StringFactor($id, $name, $source, $baseline, $constraints);
    }

    /** @param list<DecimalRange|Required|Nullable> $constraints */
    public static function decimal(string $id, string $name, FactorSource $source, string $baseline, array $constraints): DecimalFactor
    {
        return new DecimalFactor($id, $name, $source, $baseline, $constraints);
    }

    /** @param list<DateRange|Required|Nullable> $constraints */
    public static function date(string $id, string $name, FactorSource $source, string $baseline, array $constraints): DateFactor
    {
        return new DateFactor($id, $name, $source, $baseline, $constraints);
    }

    /** @param list<DateTimeRange|Required|Nullable> $constraints */
    public static function dateTime(string $id, string $name, FactorSource $source, string $baseline, array $constraints): DateTimeFactor
    {
        return new DateTimeFactor($id, $name, $source, $baseline, $constraints);
    }

    /**
     * @param list<int|string|bool> $baseline
     * @param list<CollectionSize|UniqueItems|Required|Nullable> $constraints
     */
    public static function collection(string $id, string $name, FactorSource $source, array $baseline, array $constraints): CollectionFactor
    {
        return new CollectionFactor($id, $name, $source, $baseline, $constraints);
    }

    /** @param list<EnumValues|Required|Nullable> $constraints */
    public static function enum(string $id, string $name, FactorSource $source, int|string $baseline, array $constraints): EnumFactor
    {
        return new EnumFactor($id, $name, $source, $baseline, $constraints);
    }

    /** @param non-empty-list<\BackedEnum> $allowedCases */
    public static function backedEnum(
        string $id,
        string $name,
        FactorSource $source,
        \BackedEnum $baseline,
        array $allowedCases,
        int|string $invalidExample,
        string $constraintId = 'enum-values',
    ): EnumFactor {
        $values = array_map(static fn (\BackedEnum $case): int|string => $case->value, $allowedCases);
        return new EnumFactor($id, $name, $source, $baseline->value, [new EnumValues($constraintId, $values, $invalidExample)]);
    }

    /** @param list<BooleanValues|Required|Nullable> $constraints */
    public static function boolean(string $id, string $name, FactorSource $source, bool $baseline, array $constraints): BooleanFactor
    {
        return new BooleanFactor($id, $name, $source, $baseline, $constraints);
    }
}
