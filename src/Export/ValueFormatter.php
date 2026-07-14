<?php

declare(strict_types=1);

namespace AtaiKyoukai\Export;

use AtaiKyoukai\Definition\MissingValue;

/** @internal */
final class ValueFormatter
{
    public function format(mixed $value, Locale $locale): string
    {
        if ($value instanceof MissingValue) { return $locale === Locale::Japanese ? '項目なし' : 'Missing'; }
        if ($value === null) { return 'null'; }
        if ($value === '') { return $locale === Locale::Japanese ? '空文字' : 'Empty string'; }
        if (is_bool($value)) { return $value ? 'true' : 'false'; }
        if (is_array($value)) { return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR); }
        if (is_int($value) || is_float($value) || is_string($value)) { return (string) $value; }
        throw new \InvalidArgumentException('Only JSON-compatible values can be formatted.');
    }
}
