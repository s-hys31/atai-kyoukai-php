<?php

declare(strict_types=1);

namespace AtaiKyoukai\Export;

enum Locale: string
{
    case Japanese = 'ja';
    case English = 'en';

    public static function fromArgument(string $value): self
    {
        return self::tryFrom($value)
            ?? throw new \InvalidArgumentException("Unsupported locale: {$value}. Use ja or en.");
    }
}
