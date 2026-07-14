<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

final readonly class Binding
{
    private function __construct(public BindingKind $kind, public string $locator)
    {
        if ($locator === '') {
            throw new \InvalidArgumentException('A binding locator cannot be empty.');
        }
    }

    public static function requestBody(string $jsonPointer): self { return new self(BindingKind::RequestBody, $jsonPointer); }
    public static function requestQuery(string $parameter): self { return new self(BindingKind::RequestQuery, $parameter); }
    public static function requestPath(string $parameter): self { return new self(BindingKind::RequestPath, $parameter); }
    public static function requestHeader(string $header): self { return new self(BindingKind::RequestHeader, $header); }
    public static function requestCookie(string $cookie): self { return new self(BindingKind::RequestCookie, $cookie); }
    public static function database(string $locator): self { return new self(BindingKind::Database, $locator); }
    public static function clock(string $locator): self { return new self(BindingKind::Clock, $locator); }
    public static function identity(string $locator): self { return new self(BindingKind::Identity, $locator); }
    public static function config(string $locator): self { return new self(BindingKind::Config, $locator); }
    public static function external(string $locator): self { return new self(BindingKind::External, $locator); }
    public static function custom(string $locator): self { return new self(BindingKind::Custom, $locator); }
}
