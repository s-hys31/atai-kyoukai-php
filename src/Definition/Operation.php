<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class Operation
{
    public function __construct(
        public string $id,
        public string $method,
        public string $path,
    ) {
        if ($id === '' || ($method = strtoupper($method)) === '' || $path === '') {
            throw new \InvalidArgumentException('Operation id, method, and path cannot be empty.');
        }

        if ($method !== $this->method || preg_match('/^[A-Z]+$/D', $method) !== 1) {
            throw new \InvalidArgumentException('HTTP method must contain uppercase ASCII letters only.');
        }

        if (!str_starts_with($path, '/')) {
            throw new \InvalidArgumentException('Operation path must start with a slash.');
        }
    }
}
