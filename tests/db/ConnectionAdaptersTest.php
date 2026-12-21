<?php

declare(strict_types=1);

namespace yii\leap\tests\db;

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use yii\db\Connection;
use yii\db\Migration;
use yii\leap\db\ConnectionReader;
use yii\leap\db\MigrationExecutor;
use yii\leap\db\Statement;
use yii\leap\tests\support\yii\YiiApplication;

use function ob_get_clean;
use function ob_start;

/**
 * Tests for {@see ConnectionReader} and {@see MigrationExecutor} on an in-memory SQLite connection.
 */
#[RunTestsInSeparateProcesses]
final class ConnectionAdaptersTest extends TestCase
{
    public function testExecutorRunsTheStatementThroughTheMigration(): void
    {
        $db = YiiApplication::create()->get('db');
        self::assertInstanceOf(Connection::class, $db);
        $migration = new Migration(['db' => $db]);

        ob_start();
        (new MigrationExecutor($migration))->execute(new Statement('CREATE TABLE t (v TEXT)'));
        (new MigrationExecutor($migration))->execute(new Statement('INSERT INTO t (v) VALUES (:v)', [':v' => 'x']));
        $output = (string) ob_get_clean();

        self::assertSame('x', $db->createCommand('SELECT v FROM t')->queryScalar(), 'Bound values must reach the database.');
        self::assertStringContainsString('execute SQL: INSERT INTO t (v) VALUES (:v)', $output, 'The migration prints each statement.');
    }

    public function testReaderReturnsNamedRowsFromThePrimaryServer(): void
    {
        $db = YiiApplication::create(
            [
                'components' => [
                    'db' => [
                        'class' => Connection::class,
                        'dsn' => 'sqlite::memory:',
                        'slaves' => [['dsn' => 'sqlite::memory:']],
                    ],
                ],
            ],
        )->get('db');
        self::assertInstanceOf(Connection::class, $db);
        $db->createCommand('CREATE TABLE t (a TEXT, b INTEGER)')->execute();
        $db->createCommand("INSERT INTO t (a, b) VALUES ('x', 1), ('y', 2)")->execute();

        $rows = (new ConnectionReader($db))->rows(new Statement('SELECT a, b FROM t WHERE b > :b ORDER BY a', [':b' => '0']));

        self::assertEquals([['a' => 'x', 'b' => 1], ['a' => 'y', 'b' => 2]], $rows, 'Rows of the primary, where the table exists.');
    }
}
