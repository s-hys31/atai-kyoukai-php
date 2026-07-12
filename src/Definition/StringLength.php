<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class StringLength implements Constraint
{
    public function __construct(
        public string $id,
        public int $minimum,
        public int $maximum,
        public string $fillCharacter = 'A',
    ) {
        if ($id === '') {
            throw new \InvalidArgumentException('Constraint id cannot be empty.');
        }
        if ($minimum < 0 || $minimum > $maximum || $maximum === PHP_INT_MAX) {
            throw new \InvalidArgumentException('String length requires 0 <= minimum <= maximum.');
        }
        if (self::characters($fillCharacter) !== 1) {
            throw new \InvalidArgumentException('String length fill character must contain exactly one Unicode character.');
        }
    }

    public static function characters(string $value): int
    {
        $result = preg_match_all('/./us', $value, $matches);
        if ($result === false) {
            throw new \InvalidArgumentException('String must be valid UTF-8.');
        }
        return $result;
    }
}
