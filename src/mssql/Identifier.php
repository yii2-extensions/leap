<?php

declare(strict_types=1);

namespace yii\leap\mssql;

use function array_map;
use function explode;
use function implode;
use function str_contains;
use function str_replace;

/**
 * Quotes SQL Server identifiers.
 *
 * Quoting doubles a closing bracket inside the name, as SQL Server requires, on both Yii lines (Yii 2.0.x quotes table
 * names without escaping).
 */
final class Identifier
{
    /**
     * Returns `$rawName`, a table name as Yii resolves it (`session`, `dbo.session`), in the form that `OBJECT_ID()`
     * resolves: each dot-separated part quoted. A name that already contains a bracket is returned unchanged.
     */
    public static function objectName(string $rawName): string
    {
        if (str_contains($rawName, '[')) {
            return $rawName;
        }

        return implode('.', array_map(self::quote(...), explode('.', $rawName)));
    }

    /**
     * Returns the one-part identifier `$name` enclosed in brackets.
     */
    public static function quote(string $name): string
    {
        return '[' . str_replace(']', ']]', $name) . ']';
    }
}
