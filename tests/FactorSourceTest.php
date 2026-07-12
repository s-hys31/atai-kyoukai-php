<?php

declare(strict_types=1);

namespace AtaiKyoukai\Tests;

use AtaiKyoukai\Definition\FactorSource;
use AtaiKyoukai\Definition\FactorSourceKind;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class FactorSourceTest extends TestCase
{
    #[Test]
    public function named_factories_cover_supported_input_sources(): void
    {
        self::assertSame(FactorSourceKind::RequestQuery, FactorSource::requestQuery('page')->kind);
        self::assertSame(FactorSourceKind::RequestPath, FactorSource::requestPath('orderId')->kind);
        self::assertSame(FactorSourceKind::RequestHeader, FactorSource::requestHeader('X-Tenant')->kind);
        self::assertSame(FactorSourceKind::RequestCookie, FactorSource::requestCookie('session')->kind);
        self::assertSame(FactorSourceKind::Clock, FactorSource::clock('system-clock')->kind);
        self::assertSame(FactorSourceKind::Identity, FactorSource::identity('current-user.role')->kind);
        self::assertSame(FactorSourceKind::Config, FactorSource::config('orders.limit')->kind);
        self::assertSame(FactorSourceKind::External, FactorSource::external('inventory.available')->kind);
    }
}
