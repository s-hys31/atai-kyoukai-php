<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class Partition
{
    /** @param array<string, string> $labels */
    public function __construct(
        public string $id,
        public array $labels = [],
    ) {
        if ($id === '') {
            throw new \InvalidArgumentException('Partition id cannot be empty.');
        }

        foreach ($labels as $locale => $label) {
            if ($locale === '' || $label === '') {
                throw new \InvalidArgumentException('Partition locale and label cannot be empty.');
            }
        }
    }

    public static function valid(): self
    {
        return new self('valid', ['ja' => '有効範囲', 'en' => 'Valid range']);
    }

    public static function invalid(): self
    {
        return new self('invalid', ['ja' => '無効範囲', 'en' => 'Invalid range']);
    }

    public function label(string $locale): string
    {
        return $this->labels[$locale] ?? $this->id;
    }
}
