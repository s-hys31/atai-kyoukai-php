<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

enum FactorSourceKind: string
{
    case RequestBody = 'request.body';
    case RequestQuery = 'request.query';
    case RequestPath = 'request.path';
    case RequestHeader = 'request.header';
    case RequestCookie = 'request.cookie';
    case Database = 'database';
    case Clock = 'clock';
    case Identity = 'identity';
    case Config = 'config';
    case External = 'external';
    case Custom = 'custom';
}
