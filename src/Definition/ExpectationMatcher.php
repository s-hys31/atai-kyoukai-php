<?php

declare(strict_types=1);

namespace AtaiKyoukai\Definition;

enum ExpectationMatcher: string
{
    case Equals = 'equals';
    case Contains = 'contains';
    case Absent = 'absent';
    case Count = 'count';
}
