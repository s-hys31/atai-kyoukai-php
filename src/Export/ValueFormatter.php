<?php

declare(strict_types=1);

namespace AtaiKyoukai\Export;

use AtaiKyoukai\Definition\MissingValue;

/** @internal */
final class ValueFormatter
{
    /** @param int|string|bool|list<int|string|bool>|null|MissingValue $value */
    public function format(int|string|bool|array|null|MissingValue $value, Locale $locale): string
    {
        if ($value instanceof MissingValue) {
            return $locale === Locale::Japanese ? '項目なし' : 'Missing';
        }
        if ($value === null) {
            return 'null';
        }
        if ($value === '') {
            return $locale === Locale::Japanese ? '空文字' : 'Empty string';
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        }
        return (string) $value;
    }
}
