<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class Context
{
    /**
     * @param array<string, int|string|bool|list<int|string|bool>> $baselines Factor baseline overrides
     * @param array<string, list<Constraint>> $constraintOverrides
     * @param array<string, string> $labels
     */
    public function __construct(
        public string $id,
        public array $baselines,
        public array $constraintOverrides = [],
        public array $labels = [],
        public ?string $description = null,
    ) {
        if ($id === '') {
            throw new \InvalidArgumentException('Context id cannot be empty.');
        }
        foreach ($labels as $locale => $label) {
            if ($locale === '' || $label === '') {
                throw new \InvalidArgumentException('Context locale and label cannot be empty.');
            }
        }
    }

    public function label(string $locale): string
    {
        return $this->labels[$locale] ?? $this->id;
    }
}
