<?php

declare(strict_types=1);

namespace yii\leap\tests\diagnostic;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use yii\leap\diagnostic\DatabaseCheck;
use yii\leap\diagnostic\Result;
use yii\leap\diagnostic\Status;

/**
 * Unit tests for {@see DatabaseCheck}.
 */
final class DatabaseCheckTest extends TestCase
{
    /**
     * @return array<string, array{string, string, string|null}>
     */
    public static function provideEngines(): array
    {
        return [
            'MySQL' => ['mysql', '8.0.36', 'mysql'],
            'MariaDB through mysqli' => ['mysqli', '10.11.6-mariadb', 'mariadb'],
            'SQL Server through sqlsrv' => ['sqlsrv', '16.00.4325', 'mssql'],
            'SQL Server through dblib' => ['dblib', '15.0', 'mssql'],
            'SQL Server through mssql' => ['mssql', '15.0', 'mssql'],
            'Oracle' => ['oci', '19.3', 'oci'],
            'Oracle through oci8' => ['oci8', '19.3', 'oci'],
            'SQLite' => ['sqlite', '3.46.1', 'sqlite'],
            'SQLite 2' => ['sqlite2', '2.8', 'sqlite'],
            'PostgreSQL' => ['pgsql', '17.2', 'pgsql'],
            'CUBRID' => ['cubrid', '10.2', 'cubrid'],
            'unknown driver' => ['firebird', '4.0', null],
        ];
    }

    /**
     * @return array<string, array{string, string, string, Status, string, string}>
     */
    public static function provideResults(): array
    {
        return [
            'MySQL below 8.0' => ['mysql', '5.7.44', '22.0', Status::Fail, 'MySQL 5.7.44', 'MySQL 8.0 or later'],
            'MariaDB with the 5.5.5 prefix' => [
                'mysql',
                '5.5.5-10.6.12-MariaDB-1:10.6.12+maria~ubu2004',
                '22.0',
                Status::Pass,
                'MariaDB 10.6.12',
                'MariaDB 10.6 or later',
            ],
            'MariaDB below 10.6' => ['mysql', '10.5.27-MariaDB', '22.0', Status::Fail, 'MariaDB 10.5.27', 'MariaDB 10.6 or later'],
            'SQL Server 2017' => [
                'sqlsrv',
                '14.00.3456',
                '22.0',
                Status::Fail,
                'SQL Server 14.00.3456 (2017)',
                'SQL Server 15.0 (2019) or later',
            ],
            'SQL Server of an unknown release' => [
                'sqlsrv',
                '18.0.1',
                '22.0',
                Status::Pass,
                'SQL Server 18.0.1',
                'SQL Server 15.0 (2019) or later',
            ],
            'PostgreSQL 13' => ['pgsql', '13.16 (Debian)', '22.0', Status::Fail, 'PostgreSQL 13.16', 'PostgreSQL 14 or later'],
            'PostgreSQL 14' => ['pgsql', '14.0', '22.0', Status::Pass, 'PostgreSQL 14.0', 'PostgreSQL 14 or later'],
            'PostgreSQL on 2.0.x' => ['pgsql', '9.6.24', '2.0.55', Status::Pass, 'PostgreSQL 9.6.24', 'PostgreSQL 8.4 or later'],
            'SQLite below 3.35' => ['sqlite', '3.31.1', '22.0', Status::Fail, 'SQLite 3.31.1', 'SQLite 3.35 or later'],
            'Oracle 12.1' => ['oci', '12.1.0.2.0', '22.0', Status::Pass, 'Oracle 12.1.0.2.0', 'Oracle 12.1 or later'],
            'unrecognized version' => ['mysql', 'unknown', '22.0', Status::Warning, "MySQL 'unknown'", 'MySQL 8.0 or later'],
            'MySQL on 2.0.x' => ['mysql', '5.7.44', '2.0.50', Status::Info, 'MySQL 5.7.44', 'no stated minimum for MySQL'],
        ];
    }

    public function testCubridFailsOnYii22(): void
    {
        self::assertEquals(
            new Result(
                'database',
                'db',
                Status::Fail,
                'CUBRID 10.2.1.8616',
                'MySQL, MariaDB, SQL Server, Oracle, PostgreSQL or SQLite',
                'Yii 22.0 removed CUBRID support; move the data to another database engine before upgrading.',
            ),
            DatabaseCheck::run('db', 'cubrid', '10.2.1.8616', '22.0'),
            'Failure.',
        );
    }

    #[DataProvider('provideEngines')]
    public function testEngineOfTheDriver(string $driver, string $version, string|null $expected): void
    {
        self::assertSame($expected, DatabaseCheck::engine($driver, $version), 'Engine.');
    }

    #[DataProvider('provideResults')]
    public function testRunComparesWithTheMinimum(
        string $driver,
        string $serverVersion,
        string $target,
        Status $status,
        string $observed,
        string $required,
    ): void {
        $result = DatabaseCheck::run('db', $driver, $serverVersion, $target);

        self::assertSame($status, $result->status, 'Status.');
        self::assertSame($observed, $result->observed, 'Observed engine and version.');
        self::assertSame($required, $result->required, 'Required version.');
    }

    public function testRunMessages(): void
    {
        self::assertSame(
            'upgrade the MySQL server to 8.0 or later before the switch to Yii 22.0.',
            DatabaseCheck::run('db', 'mysql', '5.7.44', '22.0')->action,
            'Failure action.',
        );
        self::assertSame('none.', DatabaseCheck::run('db', 'mysql', '8.4.0', '22.0')->action, 'Pass action.');
        self::assertSame(
            'none; Yii 2.0.50 states no minimum MySQL version.',
            DatabaseCheck::run('db', 'mysql', '5.7.44', '2.0.50')->action,
            'Information action.',
        );
        self::assertSame(
            'the server version was not recognized; check it by hand.',
            DatabaseCheck::run('db', 'mysql', 'unknown', '22.0')->action,
            'Warning action.',
        );
    }

    public function testUnknownDriverWarns(): void
    {
        self::assertEquals(
            new Result(
                'database',
                'db (slave 1)',
                Status::Warning,
                "driver 'firebird'",
                'a database engine that Yii supports',
                'leap knows no requirement for this driver; check it against the release notes of the target.',
            ),
            DatabaseCheck::run('db (slave 1)', 'firebird', '4.0', '22.0'),
            'Warning.',
        );
    }

    public function testUnverifiedServerOfARemovedDriverFails(): void
    {
        self::assertEquals(
            new Result(
                'database',
                'db',
                Status::Fail,
                'CUBRID, connection failed',
                'MySQL, MariaDB, SQL Server, Oracle, PostgreSQL or SQLite',
                'Yii 22.0 removed CUBRID support; move the data to another database engine before upgrading.',
            ),
            DatabaseCheck::unverified('db', 'cubrid', 'connection failed', '22.0'),
            'No version of the server is supported.',
        );
    }

    public function testUnverifiedServerWarns(): void
    {
        self::assertEquals(
            new Result(
                'database',
                'db',
                Status::Warning,
                'connection failed',
                'a reachable database server whose version Yii 22.0 supports',
                'the server version was not verified: start the server or correct the connection configuration, and run '
                . 'the check again before the switch to Yii 22.0.',
            ),
            DatabaseCheck::unverified('db', 'mysql', 'connection failed', '22.0'),
            'Warning.',
        );
        self::assertSame(
            Status::Warning,
            DatabaseCheck::unverified('db', 'cubrid', 'connection failed', '2.0.56')->status,
            'Yii 2.0.x supports CUBRID.',
        );
    }
}
