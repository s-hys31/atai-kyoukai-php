<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class Context
{
    /**
     * @param array<string, mixed> $baselineOverrides
     * @param array<string, string> $labels
     */
    public function __construct(
        public string $id,
        public array $baselineOverrides = [],
        public array $labels = [],
        public ?string $description = null,
    ) {
        if ($id === '' || in_array('', $labels, true)) { throw new \InvalidArgumentException('Context id and labels cannot be empty.'); }
    }
    /**
     * @param array<string, mixed> $baselineOverrides
     * @param array<string, string> $labels
     */
    public static function named(string $id, array $baselineOverrides = [], array $labels = [], ?string $description = null): self { return new self($id, $baselineOverrides, $labels, $description); }
    public function label(string $locale): string { return $this->labels[$locale] ?? $this->id; }
}
