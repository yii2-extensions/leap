<?php

declare(strict_types=1);

namespace yii\leap\db;

use function is_scalar;
use function is_string;

/**
 * Reads typed values from database rows, whose drivers return numbers and flags as `int` or `string`.
 */
final class Row
{
    /**
     * Returns whether the column `$key` holds a true flag (`1`, `'1'` or `true`).
     *
     * @param array<string, mixed> $row
     */
    public static function flag(array $row, string $key): bool
    {
        return self::string($row, $key) === '1';
    }

    /**
     * Returns the column `$key` as an integer, or `0` when it is missing or not numeric.
     *
     * @param array<string, mixed> $row
     */
    public static function int(array $row, string $key): int
    {
        return (int) self::string($row, $key);
    }
    /**
     * Returns `$row` with its integer keys removed.
     *
     * @param array<mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function keyed(array $row): array
    {
        $keyed = [];

        foreach ($row as $key => $value) {
            if (is_string($key)) {
                $keyed[$key] = $value;
            }
        }

        return $keyed;
    }

    /**
     * Returns the column `$key` as a string, or an empty string when it is missing, `null` or not scalar.
     *
     * @param array<string, mixed> $row
     */
    public static function string(array $row, string $key): string
    {
        $value = $row[$key] ?? null;

        return is_scalar($value)
            ? (string) $value
            : '';
    }
}
