<?php

declare(strict_types=1);

namespace AtaiKyoukai\Export\Internal;

/** @internal */
final class MarkdownTableCell
{
    public static function escape(string $value): string
    {
        $singleLine = str_replace(["\r\n", "\r", "\n"], ' ', $value);
        return str_replace('|', '&#124;', $singleLine);
    }
}
