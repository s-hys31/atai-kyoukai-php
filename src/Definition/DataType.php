<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

enum DataType: string
{
    case Integer = 'integer';
    case String = 'string';
    case Boolean = 'boolean';
    case Decimal = 'decimal';
    case Date = 'date';
    case DateTime = 'datetime';
    case List = 'list';
    case Record = 'record';
    case Dataset = 'dataset';
}
