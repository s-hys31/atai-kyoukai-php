<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class FactorSource
{
    private function __construct(
        public FactorSourceKind $kind,
        public string $locator,
    ) {
        if ($locator === '') {
            throw new \InvalidArgumentException('A factor source locator cannot be empty.');
        }
    }

    public static function requestBody(string $jsonPointer): self
    {
        return new self(FactorSourceKind::RequestBody, $jsonPointer);
    }

    public static function requestQuery(string $parameter): self
    {
        return new self(FactorSourceKind::RequestQuery, $parameter);
    }

    public static function requestPath(string $parameter): self
    {
        return new self(FactorSourceKind::RequestPath, $parameter);
    }

    public static function requestHeader(string $header): self
    {
        return new self(FactorSourceKind::RequestHeader, $header);
    }

    public static function requestCookie(string $cookie): self
    {
        return new self(FactorSourceKind::RequestCookie, $cookie);
    }

    public static function database(string $locator): self
    {
        return new self(FactorSourceKind::Database, $locator);
    }

    public static function clock(string $locator): self
    {
        return new self(FactorSourceKind::Clock, $locator);
    }

    public static function identity(string $locator): self
    {
        return new self(FactorSourceKind::Identity, $locator);
    }

    public static function config(string $locator): self
    {
        return new self(FactorSourceKind::Config, $locator);
    }

    public static function external(string $locator): self
    {
        return new self(FactorSourceKind::External, $locator);
    }

    public static function custom(FactorSourceKind $kind, string $locator): self
    {
        return new self($kind, $locator);
    }
}
