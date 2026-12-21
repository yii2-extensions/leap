<?php

declare(strict_types=1);

namespace yii\leap\tests\diagnostic;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use yii\leap\diagnostic\Requirements;

/**
 * Unit tests for {@see Requirements}.
 */
final class RequirementsTest extends TestCase
{
    /**
     * @return array<string, array{string, string, string|null}>
     */
    public static function provideDatabaseMinimums(): array
    {
        return [
            '22.0 MySQL' => ['22.0', 'mysql', '8.0'],
            '22.0 MariaDB' => ['22.0.x-dev', 'mariadb', '10.6'],
            '22.0 SQL Server' => ['22.0', 'mssql', '15.0'],
            '22.0 Oracle' => ['22.0', 'oci', '12.1'],
            '22.0 PostgreSQL (guide, not the changelog)' => ['22.0', 'pgsql', '14'],
            '22.0 SQLite' => ['22.0', 'sqlite', '3.35'],
            '22.0 CUBRID' => ['22.0', 'cubrid', null],
            '2.0.x PostgreSQL' => ['2.0.55', 'pgsql', '8.4'],
            '2.0.x SQL Server' => ['2.0.55', 'mssql', '10.0'],
            '2.0.x CUBRID' => ['2.0.13', 'cubrid', '9.3'],
            '2.0.x MySQL' => ['2.0.55', 'mysql', null],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function providePhpFloors(): array
    {
        return [
            'supported starting point' => ['2.0.13', '5.4'],
            'last release on PHP 5.4' => ['2.0.49.4', '5.4'],
            'first release on PHP 7.3' => ['2.0.50', '7.3'],
            'last release on PHP 7.3' => ['2.0.53', '7.3'],
            'pre-release of the PHP 7.4 floor' => ['2.0.54-dev', '7.3'],
            'first release on PHP 7.4' => ['2.0.54', '7.4'],
            'branch' => ['2.0.x-dev', '7.4'],
            'Yii 22.0' => ['22.0', '8.3'],
        ];
    }

    /**
     * @return array<string, array{string, string, bool}>
     */
    public static function provideVersionComparisons(): array
    {
        return [
            'equal with fewer parts' => ['8.3', '8.3.0', true],
            'equal with more parts' => ['8.3.0', '8.3', true],
            'patch above' => ['8.3.14', '8.3', true],
            'minor below' => ['8.2.29', '8.3', false],
            'suffix' => ['10.6.12-MariaDB', '10.6', true],
            'leading zeros' => ['16.00.4325', '15.0', true],
            'two digit minor' => ['3.35.5', '3.4', true],
            'no version' => ['unknown', '1.0', false],
            'version after text' => ['release 9.0', '1.0', false],
        ];
    }

    #[DataProvider('provideDatabaseMinimums')]
    public function testDatabaseMinimumOfTheTarget(string $target, string $engine, string|null $expected): void
    {
        self::assertSame($expected, Requirements::database($target, $engine), 'Minimum version.');
    }

    public function testIsYii22(): void
    {
        self::assertTrue(Requirements::isYii22('22.0.x-dev'), 'Branch of the 22.x line.');
        self::assertFalse(Requirements::isYii22('2.0.55'), 'A 2.0.x release.');
    }

    #[DataProvider('provideVersionComparisons')]
    public function testMeetsComparesNumericParts(string $observed, string $minimum, bool $expected): void
    {
        self::assertSame($expected, Requirements::meets($observed, $minimum), 'Comparison result.');
    }

    #[DataProvider('providePhpFloors')]
    public function testPhpFloorOfTheTarget(string $target, string $expected): void
    {
        self::assertSame($expected, Requirements::php($target), 'PHP floor.');
    }
}
