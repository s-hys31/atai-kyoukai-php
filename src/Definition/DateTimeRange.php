<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class DateTimeRange implements Constraint
{
    public \DateTimeImmutable $minimumDateTime;
    public \DateTimeImmutable $maximumDateTime;

    public function __construct(
        public string $id,
        public string $minimum,
        public string $maximum,
        public int $precisionSeconds = 1,
        public bool $exclusiveMinimum = false,
        public bool $exclusiveMaximum = false,
    ) {
        $this->minimumDateTime = self::parse($minimum);
        $this->maximumDateTime = self::parse($maximum);
        if ($id === '' || $precisionSeconds < 1 || $this->minimumDateTime > $this->maximumDateTime) {
            throw new \InvalidArgumentException('DateTime range id, precision, and order must be valid.');
        }
    }

    public static function parse(string $value): \DateTimeImmutable
    {
        $utc = str_ends_with($value, 'Z');
        $format = $utc ? '!Y-m-d\TH:i:s\Z' : '!Y-m-d\TH:i:sP';
        $date = \DateTimeImmutable::createFromFormat($format, $value, $utc ? new \DateTimeZone('UTC') : null);
        $errors = \DateTimeImmutable::getLastErrors();
        if ($date === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            throw new \InvalidArgumentException("Invalid ISO datetime with seconds and UTC offset: {$value}");
        }
        return $date;
    }

    public static function canonical(\DateTimeImmutable $value): string
    {
        return $value->format('Y-m-d\TH:i:sP');
    }

    public function contains(\DateTimeImmutable $value): bool
    {
        return ($this->exclusiveMinimum ? $value > $this->minimumDateTime : $value >= $this->minimumDateTime)
            && ($this->exclusiveMaximum ? $value < $this->maximumDateTime : $value <= $this->maximumDateTime);
    }
}
