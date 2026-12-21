<?php

declare(strict_types=1);

namespace yii\leap\tests\integration\mssql;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use yii\console\Application;
use yii\console\ExitCode;
use yii\db\Connection;
use yii\db\Migration;
use yii\leap\db\Row;
use yii\leap\diagnostic\Diagnostic;
use yii\leap\diagnostic\Options;
use yii\leap\diagnostic\Report;
use yii\leap\diagnostic\Result;
use yii\leap\diagnostic\Status;
use yii\leap\tests\support\yii\BufferedLeapController;
use yii\web\DbSession;

use function array_filter;
use function array_keys;
use function array_values;
use function dirname;
use function is_array;
use function ob_get_clean;
use function ob_start;
use function str_starts_with;

/**
 * Integration tests against a SQL Server: the catalog queries of the diagnostic and the two leap migrations, from the
 * schema that the Yii 2.0.55 migrations create to the schema that the Yii 22.0 migrations create.
 *
 * Run them with `vendor/bin/phpunit --group mssql`; see `docs/testing.md` for the connection variables. The Yii line is
 * the installed 2.0.55; the Yii 22.0 side is the transcribed 22.0 schema ({@see MssqlDatabase::createFresh22Schema()})
 * and the statements that the 22.0 `DbManager` issues on SQL Server.
 */
#[Group('mssql')]
#[RunTestsInSeparateProcesses]
final class MssqlUpgradeTest extends TestCase
{
    private Application $app;

    public function testDiagnosticReportsTheLegacySchemaAndPassesAfterTheMigrations(): void
    {
        MssqlDatabase::createLegacySchema($this->app);
        $this->app->controllerMap['leap'] = BufferedLeapController::class;

        $before = new BufferedLeapController('leap', $this->app);
        $exitCode = $before->runAction('check', ['22.0']);

        self::assertSame(ExitCode::UNSPECIFIED_ERROR, $exitCode, 'The legacy schema fails the gate.');
        self::assertStringContainsString(
            '[FAIL] mssql-session [dbo].[session].[data]: observed nvarchar(max) NULL; required varbinary(max) NULL;',
            $before->output,
            'Session column of the Yii 2.0.55 migration.',
        );
        self::assertStringContainsString(
            '[FAIL] mssql-rbac [dbo].[trigger_delete_auth_item_child]: observed present; required absent;',
            $before->output,
            'Legacy trigger.',
        );
        self::assertStringContainsString('[PASS] database db: observed SQL Server ', $before->output, 'Server version.');

        self::migrate($this->app);
        $after = new BufferedLeapController('leap', $this->app);
        $after->runAction('check', ['22.0']);

        self::assertStringNotContainsString('[FAIL] mssql', $after->output, 'Nothing left to migrate.');
        self::assertStringContainsString(
            '[PASS] mssql-rbac [dbo].[auth_item_child].[child]: observed ON DELETE NO ACTION ON UPDATE NO ACTION, trusted;',
            $after->output,
            'Child key without actions.',
        );
    }

    public function testFailedMigrationRollsBackEveryStatement(): void
    {
        MssqlDatabase::createLegacySchema($this->app);
        $db = MssqlDatabase::db($this->app);
        $db->createCommand("INSERT INTO [auth_item] ([name], [type]) VALUES ('admin', 1)")->execute();
        $db->createCommand('ALTER TABLE [auth_item_child] NOCHECK CONSTRAINT ALL')->execute();
        $db->createCommand("INSERT INTO [auth_item_child] ([parent], [child]) VALUES ('admin', 'ghost')")->execute();
        $snapshot = MssqlDatabase::snapshot($db, 'dbo');

        [$result, $output] = self::up($this->app, 'm261127_000002_leap_mssql_rbac_cascades');

        self::assertFalse($result, 'Re-checking the child key fails on the orphan row.');
        self::assertStringContainsString('The ALTER TABLE statement conflicted', $output, 'SQL Server error.');
        self::assertSame($snapshot, MssqlDatabase::snapshot($db, 'dbo'), 'Triggers and keys are unchanged.');
    }

    public function testInspectorReadsTheLegacySchemaAndTheUntrustedChildKey(): void
    {
        MssqlDatabase::createLegacySchema($this->app);
        $db = MssqlDatabase::db($this->app);
        self::seed($db);

        $report = (new Diagnostic($this->app))->run('22.0');

        self::assertSame(
            [
                '[dbo].[trigger_delete_auth_item_child]' => 'present',
                '[dbo].[trigger_update_auth_item_child]' => 'present',
                '[dbo].[auth_item].[rule_name]' => 'ON DELETE NO ACTION ON UPDATE NO ACTION, trusted',
                '[dbo].[auth_item_child].[parent]' => 'ON DELETE NO ACTION ON UPDATE NO ACTION, trusted',
                '[dbo].[auth_item_child].[child]' => 'ON DELETE NO ACTION ON UPDATE NO ACTION, not trusted',
                '[dbo].[auth_assignment].[item_name]' => 'ON DELETE NO ACTION ON UPDATE NO ACTION, trusted',
            ],
            self::observed($report, 'mssql-rbac'),
            'A rename through the legacy update trigger leaves the child key not trusted.',
        );
    }

    public function testMigrationsAreIdempotent(): void
    {
        MssqlDatabase::createLegacySchema($this->app);
        $db = MssqlDatabase::db($this->app);
        self::migrate($this->app);
        $snapshot = MssqlDatabase::snapshot($db, 'dbo');

        [$session, $sessionOutput] = self::up($this->app, 'm261127_000001_leap_mssql_session_data');
        [$rbac, $rbacOutput] = self::up($this->app, 'm261127_000002_leap_mssql_rbac_cascades');

        self::assertTrue($session && $rbac, 'Both succeed again.');
        self::assertSame(
            "    > [dbo].[session].[data] is already varbinary(max) NULL; nothing to change.\n",
            $sessionOutput,
            'Session: no statement.',
        );
        self::assertSame("    > the RBAC schema already matches Yii 22.0; nothing to change.\n", $rbacOutput, 'RBAC: no statement.');
        self::assertSame($snapshot, MssqlDatabase::snapshot($db, 'dbo'), 'Schema unchanged.');
    }

    public function testMigrationsProduceTheSchemaOfAFreshYii22Install(): void
    {
        MssqlDatabase::createLegacySchema($this->app);
        $db = MssqlDatabase::db($this->app);
        self::seed($db);
        $payload = 'k|s:5:"h' . "\u{e9}" . 'llo";';
        $session = $this->app->get('session');
        self::assertInstanceOf(DbSession::class, $session);
        $session->writeSession('sess-a', $payload);

        self::migrate($this->app);
        MssqlDatabase::createFresh22Schema(MssqlDatabase::application());

        $migrated = MssqlDatabase::snapshot($db, 'dbo');
        $fresh = MssqlDatabase::snapshot($db, 'fresh');

        self::assertSame($fresh['foreign_keys'], $migrated['foreign_keys'], 'Foreign keys, actions and trust.');
        self::assertSame($fresh['indexes'], $migrated['indexes'], 'Indexes.');
        self::assertSame($fresh['columns'], $migrated['columns'], 'Columns, types, nullability and order.');
        self::assertSame([], $migrated['triggers'], 'No trigger.');
        self::assertSame(
            $payload,
            $db->createCommand("SELECT [data] FROM [session] WHERE [id] = 'sess-a'")->queryScalar(),
            'The payload bytes that PHP wrote are kept.',
        );
        self::assertSame(
            ['editPost' => null, 'reader' => null],
            self::yii22Behavior($db),
            'The statements of the Yii 22.0 DbManager run on the migrated schema.',
        );
    }

    public function testPrefixedTablesFromTheFrameworkMigrations(): void
    {
        $app = MssqlDatabase::application([], ['tablePrefix' => 'x_']);
        MssqlDatabase::createLegacySchema($app);

        $before = self::observed((new Diagnostic($app))->run('22.0'), 'mssql-rbac');
        self::migrate($app);
        $after = (new Diagnostic($app))->run('22.0');

        self::assertSame(
            ['[dbo].[trigger_delete_x_auth_item_child]', '[dbo].[trigger_update_x_auth_item_child]'],
            array_values(array_filter(array_keys($before), static fn(string $subject): bool => str_starts_with($subject, '[dbo].[trigger'))),
            'Triggers named after the prefixed table.',
        );
        self::assertSame([], self::failures($after), 'No failure after the migrations.');
        self::assertSame('[dbo].[x_session].[data]', self::results($after, 'mssql-session')[0]->subject ?? null, 'Prefixed session table.');
    }

    public function testSessionTableOfAnotherDatabaseIsNotResolved(): void
    {
        $db = MssqlDatabase::db($this->app);
        $db->createCommand('CREATE TABLE [tempdb].[dbo].[leap_session] ([id] nvarchar(255) NOT NULL, [data] nvarchar(max))')->execute();

        try {
            $report = (new Diagnostic($this->app, new Options(sessionTable: 'tempdb.dbo.leap_session')))->run('22.0');
        } finally {
            $db->createCommand('DROP TABLE [tempdb].[dbo].[leap_session]')->execute();
        }

        $sessions = self::results($report, 'mssql-session');

        self::assertCount(1, $sessions, 'One session result.');
        self::assertSame(Status::Warning, $sessions[0]->status, 'A table of another database is not inspected.');
        self::assertSame('table not found', $sessions[0]->observed, 'Its object ID would name a table of this database.');
    }

    public function testTablesInNonDefaultSchemas(): void
    {
        $app = MssqlDatabase::application(
            ['itemTable' => 'rbac.auth_item', 'itemChildTable' => 'rbac.auth_item_child', 'assignmentTable' => 'rbac.auth_assignment', 'ruleTable' => 'rbac.auth_rule'],
        );
        $db = MssqlDatabase::db($app);
        self::createLegacySchemaIn($db);

        [$session] = self::up($app, 'm261127_000001_leap_mssql_session_data', ['sessionTable' => 'web.sessions']);
        [$rbac, $output] = self::up($app, 'm261127_000002_leap_mssql_rbac_cascades');
        $report = (new Diagnostic($app, new Options(sessionTable: 'web.sessions')))->run('22.0');

        self::assertTrue($session && $rbac, 'Both succeed.');
        self::assertStringContainsString('execute SQL: DROP TRIGGER [rbac].[trigger_auth_item_child]', $output, 'Trigger of the schema.');
        self::assertSame([], self::failures($report), 'No failure after the migrations.');
        self::assertSame('[web].[sessions].[data]', self::results($report, 'mssql-session')[0]->subject ?? null, 'Session table of the schema.');
        self::assertSame(
            MssqlDatabase::snapshot($db, 'rbac')['foreign_keys'],
            self::freshForeignKeys(),
            'The schema matches a fresh Yii 22.0 install.',
        );
    }

    protected function setUp(): void
    {
        $this->app = MssqlDatabase::application();
        MssqlDatabase::reset($this->app);
    }

    protected function tearDown(): void
    {
        MssqlDatabase::reset(MssqlDatabase::application());
    }

    /**
     * Creates a Yii 2.0.x shaped RBAC schema (keys without actions, an `INSTEAD OF` trigger) in the schema `rbac` and a
     * character session table in the schema `web`, by hand: the Yii 2.0.x RBAC migrations cannot create triggers for
     * tables outside the default schema.
     */
    private static function createLegacySchemaIn(Connection $db): void
    {
        foreach (
            [
                "EXEC (N'CREATE SCHEMA [rbac]')",
                "EXEC (N'CREATE SCHEMA [web]')",
                'CREATE TABLE [rbac].[auth_rule] ([name] nvarchar(64) NOT NULL PRIMARY KEY, [data] varbinary(max), [created_at] int, [updated_at] int)',
                'CREATE TABLE [rbac].[auth_item] ([name] nvarchar(64) NOT NULL PRIMARY KEY, [type] smallint NOT NULL, [description] nvarchar(max), '
                . '[rule_name] nvarchar(64) FOREIGN KEY REFERENCES [rbac].[auth_rule] ([name]), [data] varbinary(max), [created_at] int, [updated_at] int)',
                'CREATE TABLE [rbac].[auth_item_child] ([parent] nvarchar(64) NOT NULL FOREIGN KEY REFERENCES [rbac].[auth_item] ([name]), '
                . '[child] nvarchar(64) NOT NULL FOREIGN KEY REFERENCES [rbac].[auth_item] ([name]), PRIMARY KEY ([parent], [child]))',
                'CREATE TABLE [rbac].[auth_assignment] ([item_name] nvarchar(64) NOT NULL FOREIGN KEY REFERENCES [rbac].[auth_item] ([name]), '
                . '[user_id] nvarchar(64) NOT NULL, [created_at] int, PRIMARY KEY ([item_name], [user_id]))',
                'CREATE TRIGGER [rbac].[trigger_auth_item_child] ON [rbac].[auth_item] INSTEAD OF DELETE AS BEGIN '
                . 'DELETE FROM [rbac].[auth_item_child] WHERE [parent] IN (SELECT [name] FROM deleted) OR [child] IN (SELECT [name] FROM deleted); '
                . 'DELETE FROM [rbac].[auth_item] WHERE [name] IN (SELECT [name] FROM deleted); END',
                'CREATE TABLE [web].[sessions] ([id] nvarchar(255) NOT NULL PRIMARY KEY, [expire] int, [data] nvarchar(max))',
                "INSERT INTO [web].[sessions] ([id], [expire], [data]) VALUES (N'a', 1, N'k|s:1:\"x\";')",
            ] as $sql
        ) {
            $db->createCommand($sql)->execute();
        }
    }

    /**
     * @return list<Result>
     */
    private static function failures(Report $report): array
    {
        return array_values(array_filter($report->results, static fn(Result $result): bool => $result->status === Status::Fail && str_starts_with($result->check, 'mssql')));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function freshForeignKeys(): array
    {
        $row = static fn(string $table, string $column, string $referenced, string $delete, string $update): array => [
            'table' => $table,
            'column' => $column,
            'referenced_table' => $referenced,
            'on_delete' => $delete,
            'on_update' => $update,
            'is_not_trusted' => '0',
            'is_disabled' => '0',
        ];

        return [
            $row('auth_assignment', 'item_name', 'auth_item', 'CASCADE', 'CASCADE'),
            $row('auth_item', 'rule_name', 'auth_rule', 'SET_NULL', 'CASCADE'),
            $row('auth_item_child', 'child', 'auth_item', 'NO_ACTION', 'NO_ACTION'),
            $row('auth_item_child', 'parent', 'auth_item', 'CASCADE', 'CASCADE'),
        ];
    }

    private static function migrate(Application $app): void
    {
        [$session] = self::up($app, 'm261127_000001_leap_mssql_session_data');
        [$rbac] = self::up($app, 'm261127_000002_leap_mssql_rbac_cascades');

        self::assertTrue($session && $rbac, 'The leap migrations must succeed.');
    }

    /**
     * @return array<string, string>
     */
    private static function observed(Report $report, string $check): array
    {
        $observed = [];

        foreach (self::results($report, $check) as $result) {
            $observed[$result->subject] = $result->observed;
        }

        return $observed;
    }

    /**
     * @return list<Result>
     */
    private static function results(Report $report, string $check): array
    {
        return array_values(array_filter($report->results, static fn(Result $result): bool => $result->check === $check));
    }

    /**
     * Seeds RBAC rows as an application on Yii 2.0.55 holds them, and renames a child item through the legacy update
     * trigger, whose `NOCHECK`/`CHECK CONSTRAINT` pair leaves the child key not trusted.
     */
    private static function seed(Connection $db): void
    {
        foreach (
            [
                "INSERT INTO [auth_rule] ([name], [created_at]) VALUES ('isAuthor', 1)",
                "INSERT INTO [auth_item] ([name], [type], [rule_name]) VALUES ('admin', 1, NULL), ('editor', 1, NULL), "
                . "('updatePost', 2, 'isAuthor'), ('reader', 1, 'isAuthor')",
                "INSERT INTO [auth_item_child] ([parent], [child]) VALUES ('admin', 'editor'), ('editor', 'updatePost')",
                "INSERT INTO [auth_assignment] ([item_name], [user_id]) VALUES ('editor', '7')",
                "UPDATE [auth_item] SET [name] = 'editPost' WHERE [name] = 'updatePost'",
            ] as $sql
        ) {
            $db->createCommand($sql)->execute();
        }
    }

    /**
     * Runs the leap migration `$name` from the `migrations` directory, as the `migrate` command does.
     *
     * @param array<string, mixed> $config
     *
     * @return array{bool, string}
     */
    private static function up(Application $app, string $name, array $config = []): array
    {
        require_once dirname(__DIR__, 3) . "/migrations/$name.php";

        $migration = new $name(['db' => MssqlDatabase::db($app), 'compact' => false, ...$config]);
        self::assertInstanceOf(Migration::class, $migration);

        ob_start();
        $result = $migration->up() !== false;

        return [$result, (string) ob_get_clean()];
    }

    /**
     * Runs, inside rolled back transactions, the statements that the Yii 22.0 `DbManager` issues on SQL Server
     * (`removeItemSoftCascade()`, `updateItemSoftCascade()`, `removeRule()` on the 22.0 branch), and returns the rule of
     * the two items that used it, after the rule is removed.
     *
     * @return array<string, mixed>
     */
    private static function yii22Behavior(Connection $db): array
    {
        $transaction = $db->beginTransaction();
        $db->createCommand("DELETE FROM [auth_item_child] WHERE [child] = 'editor'")->execute();
        $db->createCommand("DELETE FROM [auth_item] WHERE [name] = 'editor'")->execute();
        self::assertSame('0', (string) $db->createCommand('SELECT COUNT(*) FROM [auth_assignment]')->queryScalar(), 'Assignments cascade.');
        self::assertSame([], $db->createCommand('SELECT * FROM [auth_item_child]')->queryAll(), 'Children cascade.');
        $transaction->rollBack();

        $transaction = $db->beginTransaction();
        $parents = $db->createCommand("SELECT [parent] FROM [auth_item_child] WHERE [child] = 'editor'")->queryColumn();
        $db->createCommand("DELETE FROM [auth_item_child] WHERE [child] = 'editor'")->execute();
        $db->createCommand("UPDATE [auth_item] SET [name] = 'author' WHERE [name] = 'editor'")->execute();

        foreach ($parents as $parent) {
            $db->createCommand("INSERT INTO [auth_item_child] ([parent], [child]) VALUES (:parent, 'author')", [':parent' => $parent])->execute();
        }

        self::assertSame(
            [['parent' => 'admin', 'child' => 'author'], ['parent' => 'author', 'child' => 'editPost']],
            $db->createCommand('SELECT [parent], [child] FROM [auth_item_child] ORDER BY [parent]')->queryAll(),
            'A rename cascades the parent direction and re-inserts the child direction.',
        );
        self::assertSame('author', $db->createCommand('SELECT [item_name] FROM [auth_assignment]')->queryScalar(), 'Assignment renamed.');
        $transaction->rollBack();

        $transaction = $db->beginTransaction();
        $db->createCommand("DELETE FROM [auth_rule] WHERE [name] = 'isAuthor'")->execute();
        $rules = [];
        $rows = $db->createCommand("SELECT [name], [rule_name] FROM [auth_item] WHERE [name] IN ('editPost', 'reader') ORDER BY [name]")->queryAll();

        foreach ($rows as $row) {
            if (is_array($row)) {
                $rules[Row::string(Row::keyed($row), 'name')] = $row['rule_name'] ?? null;
            }
        }

        $transaction->rollBack();

        return $rules;
    }
}
