<?php

declare(strict_types=1);

namespace AtaiKyoukai\Internal;

/** @internal */
final class CanonicalValue
{
    public static function encode(mixed $value): string
    {
        return json_encode(self::normalize($value), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR);
    }

    public static function hash(mixed $value): string { return hash('sha256', self::encode($value)); }

    public static function normalize(mixed $value): mixed
    {
        if (!is_array($value)) { return $value; }
        if (array_is_list($value)) { return array_map(self::normalize(...), $value); }
        ksort($value);
        return array_map(self::normalize(...), $value);
    }
}
