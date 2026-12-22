<?php

declare(strict_types=1);

namespace yii\leap\diagnostic;

use function preg_match;
use function stripos;

/**
 * Compares the engine and server version of a database connection with the minimum of the target release.
 *
 * MariaDB is told from MySQL as Yii 22.0 tells them apart: the server version string contains `MariaDB`.
 */
final class DatabaseCheck
{
    /**
     * Engine labels keyed by engine.
     */
    private const array LABELS = [
        'cubrid' => 'CUBRID',
        'mariadb' => 'MariaDB',
        'mssql' => 'SQL Server',
        'mysql' => 'MySQL',
        'oci' => 'Oracle',
        'pgsql' => 'PostgreSQL',
        'sqlite' => 'SQLite',
    ];

    /**
     * SQL Server product names keyed by major version.
     */
    private const array MSSQL_RELEASES = [
        10 => '2008',
        11 => '2012',
        12 => '2014',
        13 => '2016',
        14 => '2017',
        15 => '2019',
        16 => '2022',
        17 => '2025',
    ];

    /**
     * Returns the engine of the PDO driver `$driverName` with the server version `$serverVersion`, or `null` for a
     * driver that Yii does not support.
     *
     * @return 'cubrid'|'mariadb'|'mssql'|'mysql'|'oci'|'pgsql'|'sqlite'|null
     */
    public static function engine(string $driverName, string $serverVersion): string|null
    {
        return match ($driverName) {
            'mysql', 'mysqli' => stripos($serverVersion, 'MariaDB') === false ? 'mysql' : 'mariadb',
            'dblib', 'mssql', 'sqlsrv' => 'mssql',
            'oci', 'oci8' => 'oci',
            'sqlite', 'sqlite2' => 'sqlite',
            'cubrid' => 'cubrid',
            'pgsql' => 'pgsql',
            default => null,
        };
    }

    /**
     * Returns the result for the connection `$subject` with the PDO driver `$driverName` and the server version
     * string `$serverVersion` (`PDO::ATTR_SERVER_VERSION`).
     */
    public static function run(string $subject, string $driverName, string $serverVersion, string $target): Result
    {
        $engine = self::engine($driverName, $serverVersion);

        if ($engine === null) {
            return new Result(
                'database',
                $subject,
                Status::Warning,
                "driver '$driverName'",
                'a database engine that Yii supports',
                'leap knows no requirement for this driver; check it against the release notes of the target.',
            );
        }

        $label = self::LABELS[$engine];

        $version = self::version($engine, $serverVersion);

        if (Requirements::isYii22($target) && $engine === 'cubrid') {
            return self::removed($subject, "$label $version");
        }

        $observed = "$label " . ($version === '' ? "'$serverVersion'" : $version . self::release($engine, $version));

        $minimum = Requirements::database($target, $engine);

        if ($minimum === null) {
            return new Result(
                'database',
                $subject,
                Status::Info,
                $observed,
                "no stated minimum for $label",
                "none; Yii $target states no minimum $label version.",
            );
        }

        $required = "$label $minimum" . self::release($engine, $minimum) . ' or later';

        if ($version === '') {
            return new Result(
                'database',
                $subject,
                Status::Warning,
                $observed,
                $required,
                'the server version was not recognized; check it by hand.',
            );
        }

        if (Requirements::meets($version, $minimum)) {
            return new Result(
                'database',
                $subject,
                Status::Pass,
                $observed,
                $required,
                'none.',
            );
        }

        return new Result(
            'database',
            $subject,
            Status::Fail,
            $observed,
            $required,
            "upgrade the $label server to $minimum or later before the switch to Yii $target.",
        );
    }

    /**
     * Returns the result for the connection `$subject`, which could not be opened: a warning that the server version was
     * not verified, or a failure when Yii 22.0 supports no server of the PDO driver `$driverName`.
     *
     * @param string $observed What happened, without connection details.
     */
    public static function unverified(string $subject, string $driverName, string $observed, string $target): Result
    {
        if (Requirements::isYii22($target) && $driverName === 'cubrid') {
            return self::removed($subject, "CUBRID, $observed");
        }

        return new Result(
            'database',
            $subject,
            Status::Warning,
            $observed,
            "a reachable database server whose version Yii $target supports",
            'the server version was not verified: start the server or correct the connection configuration, and run the '
            . "check again before the switch to Yii $target.",
        );
    }

    /**
     * Returns the product name of a SQL Server version, such as ` (2019)`, or an empty string.
     */
    private static function release(string $engine, string $version): string
    {
        if ($engine !== 'mssql') {
            return '';
        }

        $release = self::MSSQL_RELEASES[(int) $version] ?? null;

        return $release === null
            ? ''
            : " ($release)";
    }

    private static function removed(string $subject, string $observed): Result
    {
        return new Result(
            'database',
            $subject,
            Status::Fail,
            $observed,
            'MySQL, MariaDB, SQL Server, Oracle, PostgreSQL or SQLite',
            'Yii 22.0 removed CUBRID support; move the data to another database engine before upgrading.',
        );
    }

    /**
     * Returns the version number in the server version string, or an empty string when it holds none.
     *
     * For MariaDB, the number before `-MariaDB`, which also skips the `5.5.5-` prefix that older MariaDB releases send.
     */
    private static function version(string $engine, string $serverVersion): string
    {
        $pattern = $engine === 'mariadb' ? '/(\d+(?:\.\d+)+)-MariaDB/i' : '/(\d+(?:\.\d+)+)/';

        return preg_match($pattern, $serverVersion, $matches) === 1
            ? $matches[1]
            : '';
    }
}
