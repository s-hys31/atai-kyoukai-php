<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class StringPattern implements Constraint
{
    public function __construct(
        public string $id,
        public string $pattern,
        public string $validExample,
        public string $invalidExample,
    ) {
        if ($id === '' || $pattern === '') {
            throw new \InvalidArgumentException('Constraint id and pattern cannot be empty.');
        }
        if (@preg_match($pattern, '') === false) {
            throw new \InvalidArgumentException('String pattern must be a valid PHP PCRE expression.');
        }
        if (preg_match($pattern, $validExample) !== 1) {
            throw new \InvalidArgumentException('validExample must match the pattern.');
        }
        if (preg_match($pattern, $invalidExample) !== 0) {
            throw new \InvalidArgumentException('invalidExample must not match the pattern.');
        }
    }
}
