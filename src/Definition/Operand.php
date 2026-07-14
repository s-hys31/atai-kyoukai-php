<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class Operand
{
    private function __construct(public string $kind, public mixed $value) {}
    public static function field(string $path): self { return new self('field', $path); }
    public static function element(string $id): self { return new self('element', $id); }
    public static function literal(mixed $value): self { return new self('literal', $value); }
    /** @return list<string> */
    public function references(): array { return $this->kind === 'element' && is_string($this->value) ? [$this->value] : []; }

    /**
     * @param array<mixed> $row
     * @param array<string, mixed> $fixture
     */
    public function resolve(array $row, array $fixture): mixed
    {
        if ($this->kind === 'literal') {
            return $this->value;
        }
        if (!is_string($this->value)) {
            throw new \LogicException('Reference operand must contain a string.');
        }
        if ($this->kind === 'element') {
            return $fixture[$this->value] ?? throw new \DomainException("Unknown data element: {$this->value}");
        }
        $current = $row;
        foreach (explode('.', $this->value) as $segment) {
            if (!is_array($current) || !array_key_exists($segment, $current)) {
                throw new \DomainException("Record field not found: {$this->value}");
            }
            $current = $current[$segment];
        }
        return $current;
    }
}
