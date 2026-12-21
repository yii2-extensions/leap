<?php

declare(strict_types=1);

namespace yii\leap\tests\migration;

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use yii\BaseYii;
use yii\db\Connection;
use yii\leap\migration\MssqlRbacCascades;
use yii\leap\migration\MssqlSessionData;
use yii\leap\tests\support\yii\FakeCatalog;
use yii\leap\tests\support\yii\FakeRbacCascades;
use yii\leap\tests\support\yii\FakeSessionData;
use yii\leap\tests\support\yii\FakeUpgradeMigrations;
use yii\leap\tests\support\yii\RecordingExecutor;
use yii\leap\tests\support\yii\YiiApplication;
use yii\rbac\DbManager;
use yii\rbac\PhpManager;
use yii\web\DbSession;
use yii\web\Session;

use function basename;
use function dirname;
use function get_parent_class;
use function glob;
use function ob_get_clean;
use function ob_start;

/**
 * Tests for the migration classes {@see MssqlSessionData} and {@see MssqlRbacCascades} and their files in
 * `migrations/`, on SQLite: the skipped paths, the resolved connection, and the tables they inspect.
 *
 * A connection whose driver name is forced to `sqlsrv` takes the SQL Server path; its catalog is then held in memory
 * ({@see FakeUpgradeMigrations}), so the tests see which tables the migration resolves. The SQL Server behavior itself
 * is proven by the `mssql` group.
 */
#[RunTestsInSeparateProcesses]
final class MssqlMigrationsTest extends TestCase
{
    public function testFilesInTheMigrationsDirectoryExtendTheClasses(): void
    {
        $parents = [];
        $files = glob(dirname(__DIR__, 2) . '/migrations/*.php');

        foreach ($files === false ? [] : $files as $file) {
            require_once $file;

            $parents[basename($file, '.php')] = get_parent_class(basename($file, '.php'));
        }

        self::assertSame(
            [
                'm261127_000001_leap_mssql_session_data' => MssqlSessionData::class,
                'm261127_000002_leap_mssql_rbac_cascades' => MssqlRbacCascades::class,
            ],
            $parents,
            'Each file declares the class its name gives, as the migrate command requires.',
        );
    }

    public function testRbacDownFailsExplicitly(): void
    {
        YiiApplication::create();

        [$result, $output] = self::migrate(new MssqlRbacCascades(), 'down');

        self::assertFalse($result, 'Down must fail.');
        self::assertStringContainsString(
            'failed: the RBAC trigger removal cannot be reverted; restore the database backup instead.',
            $output,
            'Reason.',
        );
    }

    public function testRbacInspectsTheTablesOfTheDbManager(): void
    {
        YiiApplication::create(
            [
                'components' => [
                    'rbacDb' => ['class' => Connection::class, 'dsn' => 'sqlite::memory:', 'driverName' => 'sqlsrv', 'tablePrefix' => 'x_'],
                    'acl' => ['class' => DbManager::class, 'db' => 'rbacDb', 'itemTable' => '{{%items}}'],
                ],
            ],
        );
        $migration = new FakeRbacCascades(['authManagerComponent' => 'acl']);

        [$result, $output] = self::migrate($migration, 'up');

        self::assertTrue($result, 'Success.');
        self::assertSame(BaseYii::$app?->get('rbacDb'), $migration->db, 'The DbManager connection must be used.');
        self::assertSame(
            [[':name' => '[x_items]'], [':name' => '[x_auth_item_child]'], [':name' => '[x_auth_assignment]'], [':name' => '[x_auth_rule]']],
            self::params(),
            'The prefixed tables of the DbManager are resolved.',
        );
        self::assertStringContainsString("skipped: the RBAC table 'x_items' does not exist", $output, 'Skip message.');
    }

    public function testRbacOnSqliteIsSkipped(): void
    {
        YiiApplication::create(['components' => ['authManager' => ['class' => DbManager::class]]]);

        [$result, $output] = self::migrate(new MssqlRbacCascades(), 'up');

        self::assertTrue($result, 'Success.');
        self::assertStringContainsString(
            "    > skipped: the connection driver is 'sqlite', not SQL Server; nothing to change.\n",
            $output,
            'Skip message.',
        );
    }

    public function testRbacWithoutApplicationComponentIsSkipped(): void
    {
        YiiApplication::create();
        $migration = new MssqlRbacCascades(['authManagerComponent' => 'missing']);
        BaseYii::$app = null;

        [$result, $output] = self::migrate($migration, 'up');

        self::assertTrue($result, 'Success.');
        self::assertStringContainsString("the component 'missing' is not a DbManager", $output, 'Skip message.');
    }

    public function testRbacWithoutDbManagerIsSkipped(): void
    {
        YiiApplication::create(['components' => ['authManager' => ['class' => PhpManager::class]]]);

        [$result, $output] = self::migrate(new MssqlRbacCascades(), 'up');

        self::assertTrue($result, 'Success.');
        self::assertStringContainsString(
            "skipped: the component 'authManager' is not a DbManager; nothing to change.",
            $output,
            'Skip message.',
        );
    }

    public function testSessionDownFailsExplicitly(): void
    {
        YiiApplication::create();

        [$result, $output] = self::migrate(new MssqlSessionData(), 'down');

        self::assertFalse($result, 'Down must fail.');
        self::assertStringContainsString(
            'failed: the session column conversion cannot be reverted; restore the database backup instead.',
            $output,
            'Reason.',
        );
    }

    public function testSessionInspectsTheTableOfTheDbSession(): void
    {
        YiiApplication::create(
            [
                'components' => [
                    'sessionDb' => ['class' => Connection::class, 'dsn' => 'sqlite::memory:', 'driverName' => 'sqlsrv', 'tablePrefix' => 'x_'],
                    'webSession' => ['class' => DbSession::class, 'db' => 'sessionDb', 'sessionTable' => '{{%sessions}}'],
                ],
            ],
        );
        $migration = new FakeSessionData(['sessionComponent' => 'webSession']);

        [$result, $output] = self::migrate($migration, 'up');

        self::assertTrue($result, 'Success.');
        self::assertSame(BaseYii::$app?->get('sessionDb'), $migration->db, 'The DbSession connection must be used.');
        self::assertSame([[':name' => '[x_sessions]']], self::params(), 'The prefixed session table is resolved.');
        self::assertStringContainsString("skipped: the session table 'x_sessions' does not exist", $output, 'Skip message.');
    }

    public function testSessionOnSqliteIsSkippedWithoutApplication(): void
    {
        YiiApplication::create();
        $migration = new MssqlSessionData();
        BaseYii::$app = null;

        [$result, $output] = self::migrate($migration, 'up');

        self::assertTrue($result, 'Success.');
        self::assertStringContainsString("the connection driver is 'sqlite', not SQL Server", $output, 'Skip message.');
    }

    public function testSessionTableOptionBypassesTheComponent(): void
    {
        YiiApplication::create(
            [
                'components' => [
                    'db' => ['class' => Connection::class, 'dsn' => 'sqlite::memory:', 'driverName' => 'sqlsrv'],
                    'sessionDb' => ['class' => Connection::class, 'dsn' => 'sqlite::memory:'],
                    'session' => ['class' => DbSession::class, 'db' => 'sessionDb'],
                ],
            ],
        );
        $migration = new FakeSessionData(['sessionTable' => 'web.sessions']);

        [$result] = self::migrate($migration, 'up');

        self::assertTrue($result, 'Success.');
        self::assertSame(BaseYii::$app?->get('db'), $migration->db, 'The migration connection must be kept.');
        self::assertSame([[':name' => '[web].[sessions]']], self::params(), 'The configured table is resolved.');
    }

    public function testSessionWithAnotherSessionClassUsesTheDefaultTable(): void
    {
        YiiApplication::create(
            [
                'components' => [
                    'db' => ['class' => Connection::class, 'dsn' => 'sqlite::memory:', 'driverName' => 'sqlsrv'],
                    'session' => ['class' => Session::class],
                ],
            ],
        );

        [$result] = self::migrate(new FakeSessionData(), 'up');

        self::assertTrue($result, 'Success.');
        self::assertSame([[':name' => '[session]']], self::params(), 'A component that is not a DbSession is ignored.');
    }

    public function testSessionWithoutComponentUsesTheDefaultTable(): void
    {
        YiiApplication::create(['components' => ['db' => ['class' => Connection::class, 'dsn' => 'sqlite::memory:', 'driverName' => 'sqlsrv']]]);

        [$result] = self::migrate(new FakeSessionData(), 'up');

        self::assertTrue($result, 'Success.');
        self::assertSame([[':name' => '[session]']], self::params(), 'The table of the Yii session migration.');
    }

    protected function setUp(): void
    {
        FakeUpgradeMigrations::$catalog = new FakeCatalog();
        FakeUpgradeMigrations::$executor = new RecordingExecutor();
    }

    /**
     * @return array{bool, string}
     */
    private static function migrate(MssqlRbacCascades|MssqlSessionData $migration, string $direction): array
    {
        ob_start();
        $result = $direction === 'up' ? $migration->up() : $migration->down() !== false;

        return [$result, (string) ob_get_clean()];
    }

    /**
     * @return list<array<string, string>>
     */
    private static function params(): array
    {
        $params = [];

        foreach (FakeUpgradeMigrations::$catalog->queries as $query) {
            $params[] = $query->params;
        }

        return $params;
    }
}
