<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class DateRange implements Constraint
{
    public \DateTimeImmutable $minimumDate;
    public \DateTimeImmutable $maximumDate;

    public function __construct(
        public string $id,
        public string $minimum,
        public string $maximum,
        public bool $exclusiveMinimum = false,
        public bool $exclusiveMaximum = false,
    ) {
        $this->minimumDate = self::parse($minimum);
        $this->maximumDate = self::parse($maximum);
        if ($id === '' || $this->minimumDate > $this->maximumDate) {
            throw new \InvalidArgumentException('Date range id and order must be valid.');
        }
    }

    public static function parse(string $value): \DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value, new \DateTimeZone('UTC'));
        $errors = \DateTimeImmutable::getLastErrors();
        if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) || $date->format('Y-m-d') !== $value) {
            throw new \InvalidArgumentException("Invalid ISO date: {$value}");
        }
        return $date;
    }

    public function contains(\DateTimeImmutable $value): bool
    {
        return ($this->exclusiveMinimum ? $value > $this->minimumDate : $value >= $this->minimumDate)
            && ($this->exclusiveMaximum ? $value < $this->maximumDate : $value <= $this->maximumDate);
    }
}
