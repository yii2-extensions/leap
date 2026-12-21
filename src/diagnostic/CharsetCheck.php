<?php

declare(strict_types=1);

namespace yii\leap\diagnostic;

use yii\leap\db\Statement;

use function array_map;
use function explode;
use function implode;
use function preg_match;
use function str_replace;
use function strpos;
use function strtolower;
use function substr;

/**
 * Compares the character set of the framework tables on MySQL and MariaDB with the charset that Yii 22.0 uses for the
 * connection, as information: the Yii 22.0 upgrade guide makes the conversion optional.
 *
 * Yii 22.0 uses `Connection::$charset`, else the `charset` of the DSN, else `utf8mb4` (`getEffectiveCharset()`), and
 * its cache, i18n, log, RBAC and session migrations create tables in that charset; tables created by Yii 2.0.x keep
 * `utf8`.
 */
final class CharsetCheck
{
    /**
     * Returns the query for the collation of the table `$rawName` (`table` or `schema.table`) in the connected database.
     */
    public static function collationQuery(string $rawName): Statement
    {
        $parts = explode('.', $rawName, 2);

        if (isset($parts[1])) {
            return new Statement(
                'SELECT TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA = :schema AND TABLE_NAME = :table',
                [':schema' => $parts[0], ':table' => $parts[1]],
            );
        }

        return new Statement(
            'SELECT TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table',
            [':table' => $rawName],
        );
    }

    /**
     * Returns the charset that Yii 22.0 uses for a MySQL connection with the `$charset` property and the DSN `$dsn`,
     * as `Connection::getEffectiveCharset()` decides on the 22.0 branch.
     */
    public static function effectiveCharset(string|null $charset, string $dsn): string
    {
        if ($charset !== null) {
            return $charset;
        }

        return preg_match('/charset=([^;]+)/i', $dsn, $matches) === 1 ? $matches[1] : 'utf8mb4';
    }

    /**
     * Returns one result per framework table of the connection `$subject`; a `null` collation means the table does
     * not exist.
     *
     * @param list<array{table: string, purpose: string, collation: string|null}> $tables
     *
     * @return list<Result>
     */
    public static function run(string $subject, string $charset, array $tables): array
    {
        $results = [];

        foreach ($tables as $table) {
            $name = "{$table['purpose']} table {$table['table']} ($subject)";

            if ($table['collation'] === null) {
                $results[] = Result::skipped('mysql-charset', $name, 'table not found');

                continue;
            }

            $observed = self::charsetOf($table['collation']);
            $value = "$observed (collation {$table['collation']})";

            if (self::canonical($observed) === self::canonical($charset)) {
                $results[] = new Result('mysql-charset', $name, Status::Pass, $value, $charset, 'none.');

                continue;
            }

            $results[] = new Result(
                'mysql-charset',
                $name,
                Status::Info,
                $value,
                "$charset (optional)",
                'optionally align the table with the connection after reviewing column and index sizes: ALTER TABLE '
                . self::quote($table['table']) . " CONVERT TO CHARACTER SET $charset;",
            );
        }

        return $results;
    }

    /**
     * Returns `$charset` lowercased, with the `utf8` alias resolved to `utf8mb3` as MySQL 8.0 and MariaDB report it.
     */
    private static function canonical(string $charset): string
    {
        $charset = strtolower($charset);

        return $charset === 'utf8' ? 'utf8mb3' : $charset;
    }

    /**
     * Returns the charset of a collation name, its part before the first underscore (`utf8mb4_unicode_ci`).
     */
    private static function charsetOf(string $collation): string
    {
        $position = strpos($collation, '_');

        return $position === false ? $collation : substr($collation, 0, $position);
    }

    /**
     * Returns `$rawName` quoted for MySQL; only the first dot separates a schema, as in {@see collationQuery()}.
     */
    private static function quote(string $rawName): string
    {
        return implode(
            '.',
            array_map(static fn(string $part): string => '`' . str_replace('`', '``', $part) . '`', explode('.', $rawName, 2)),
        );
    }
}
