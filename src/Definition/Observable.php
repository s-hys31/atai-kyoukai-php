<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class Observable
{
    public function __construct(public string $kind, public string $locator)
    {
        if ($kind === '' || $locator === '') { throw new \InvalidArgumentException('Observable kind and locator cannot be empty.'); }
    }
    public static function responseStatus(): self { return new self('response.status', 'status'); }
    public static function responseBody(string $jsonPointer): self { return new self('response.body', $jsonPointer); }
    public static function database(string $locator): self { return new self('database', $locator); }
    public static function custom(string $locator): self { return new self('custom', $locator); }
}
