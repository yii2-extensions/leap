<?php

declare(strict_types=1);

namespace yii\leap\tests\migration;

use PHPUnit\Framework\TestCase;
use yii\leap\db\Statement;
use yii\leap\migration\MssqlUpgrade;
use yii\leap\mssql\RbacTableNames;
use yii\leap\tests\support\yii\FakeCatalog;
use yii\leap\tests\support\yii\RecordingExecutor;

/**
 * Unit tests for the decisions of {@see MssqlUpgrade}, on a catalog held in memory.
 */
final class MssqlUpgradeTest extends TestCase
{
    /**
     * @var list<string>
     */
    private array $messages = [];

    public function testIsMssqlAcceptsTheSqlServerDrivers(): void
    {
        self::assertTrue(MssqlUpgrade::isMssql('sqlsrv'), 'sqlsrv is SQL Server.');
        self::assertTrue(MssqlUpgrade::isMssql('dblib'), 'dblib is SQL Server.');
        self::assertTrue(MssqlUpgrade::isMssql('mssql'), 'mssql is SQL Server.');
        self::assertFalse(MssqlUpgrade::isMssql('sqlite'), 'sqlite is not.');
    }

    public function testRbacAlreadyMigratedChangesNothing(): void
    {
        $executor = new RecordingExecutor();

        self::assertTrue($this->upgrade(self::rbacCatalog('SET_NULL', 'CASCADE'), $executor)->rbac('sqlsrv', self::names()), 'Success.');
        self::assertSame([], $executor->statements, 'Nothing executed.');
        self::assertSame(['the RBAC schema already matches Yii 22.0; nothing to change.'], $this->messages, 'Message.');
    }

    public function testRbacLegacySchemaIsMigrated(): void
    {
        $executor = new RecordingExecutor();
        $catalog = self::rbacCatalog(
            'NO_ACTION',
            'NO_ACTION',
            [
                ['schema_name' => 'dbo', 'name' => 'trigger_auth_item_child', 'is_instead_of_trigger' => '1'],
                ['schema_name' => 'dbo', 'name' => 'guard', 'is_instead_of_trigger' => '1'],
            ],
        );

        self::assertTrue($this->upgrade($catalog, $executor)->rbac('sqlsrv', self::names()), 'Success.');
        self::assertEquals(
            [
                new Statement('DROP TRIGGER [dbo].[trigger_auth_item_child]'),
                new Statement('ALTER TABLE [dbo].[auth_item] DROP CONSTRAINT [FK_rule]'),
                new Statement(
                    'ALTER TABLE [dbo].[auth_item] ADD CONSTRAINT [FK_rule] FOREIGN KEY ([rule_name]) '
                    . 'REFERENCES [dbo].[auth_rule] ([name]) ON DELETE SET NULL ON UPDATE CASCADE',
                ),
            ],
            $executor->statements,
            'Statements of the plan, in order.',
        );
        self::assertSame(
            [
                'kept [dbo].[guard]: an INSTEAD OF trigger that the Yii migrations did not create; review it.',
                '[dbo].[trigger_auth_item_child]: present, required absent.',
                '[dbo].[auth_item].[rule_name]: ON DELETE NO ACTION ON UPDATE NO ACTION, trusted, required ON DELETE SET '
                . 'NULL ON UPDATE CASCADE, trusted.',
            ],
            $this->messages,
            'One message per changed finding, after the kept trigger.',
        );
    }

    public function testRbacOnAnotherDriverIsSkipped(): void
    {
        $catalog = new FakeCatalog();

        self::assertTrue($this->upgrade($catalog, new RecordingExecutor())->rbac('pgsql', self::names()), 'Success.');
        self::assertSame([], $catalog->queries, 'The catalog is not read.');
        self::assertSame(
            ["skipped: the connection driver is 'pgsql', not SQL Server; nothing to change."],
            $this->messages,
            'Message.',
        );
    }

    public function testRbacPartialSchemaFails(): void
    {
        $executor = new RecordingExecutor();

        $result = $this->upgrade(new FakeCatalog(tables: ['[auth_item]' => ['dbo', 'auth_item']]), $executor)
            ->rbac('sqlsrv', self::names());

        self::assertFalse($result, 'Failure.');
        self::assertSame([], $executor->statements, 'Nothing executed.');
        self::assertSame(
            ['failed: RBAC tables not found: auth_item_child, auth_assignment, auth_rule; nothing was changed.'],
            $this->messages,
            'Message names the missing tables.',
        );
    }

    public function testRbacWithoutTablesIsSkipped(): void
    {
        self::assertTrue($this->upgrade(new FakeCatalog(), new RecordingExecutor())->rbac('sqlsrv', self::names()), 'Success.');
        self::assertSame(["skipped: the RBAC table 'auth_item' does not exist; nothing to change."], $this->messages, 'Message.');
    }

    public function testSessionBinaryColumnChangesNothing(): void
    {
        $executor = new RecordingExecutor();

        self::assertTrue($this->upgrade(self::sessionCatalog('varbinary'), $executor)->session('sqlsrv', 'session'), 'Success.');
        self::assertSame([], $executor->statements, 'Nothing executed.');
        self::assertSame(['[dbo].[session].[data] is already varbinary(max) NULL; nothing to change.'], $this->messages, 'Message.');
    }

    public function testSessionMissingColumnFails(): void
    {
        $catalog = new FakeCatalog(tables: ['[session]' => ['dbo', 'session']]);

        self::assertFalse($this->upgrade($catalog, new RecordingExecutor())->session('sqlsrv', 'session'), 'Failure.');
    }

    public function testSessionMissingTableIsSkipped(): void
    {
        self::assertTrue($this->upgrade(new FakeCatalog(), new RecordingExecutor())->session('sqlsrv', 'app_session'), 'Success.');
        self::assertSame(["skipped: the session table 'app_session' does not exist; nothing to change."], $this->messages, 'Message.');
    }

    public function testSessionOnAnotherDriverIsSkipped(): void
    {
        self::assertTrue($this->upgrade(new FakeCatalog(), new RecordingExecutor())->session('mysql', 'session'), 'Success.');
        self::assertSame(
            ["skipped: the connection driver is 'mysql', not SQL Server; nothing to change."],
            $this->messages,
            'Message.',
        );
    }

    public function testSessionTextColumnIsConverted(): void
    {
        $executor = new RecordingExecutor();

        self::assertTrue($this->upgrade(self::sessionCatalog('nvarchar'), $executor)->session('dblib', 'session'), 'Success.');
        self::assertCount(4, $executor->statements, 'Add, copy, drop, rename.');
        self::assertSame(
            ['converting [dbo].[session].[data] from nvarchar(max) NULL to varbinary(max) NULL.'],
            $this->messages,
            'Message.',
        );
    }

    public function testSessionUnsupportedColumnFails(): void
    {
        $executor = new RecordingExecutor();

        self::assertFalse($this->upgrade(self::sessionCatalog('xml'), $executor)->session('sqlsrv', 'session'), 'Failure.');
        self::assertSame([], $executor->statements, 'Nothing executed.');
        self::assertSame(
            ['failed: [dbo].[session]: xml NULL cannot be converted to varbinary(max) NULL.'],
            $this->messages,
            'Message.',
        );
    }

    private static function names(): RbacTableNames
    {
        return new RbacTableNames('auth_item', 'auth_item_child', 'auth_assignment', 'auth_rule');
    }

    /**
     * @param list<array<string, mixed>> $triggers
     */
    private static function rbacCatalog(string $ruleDelete, string $ruleUpdate, array $triggers = []): FakeCatalog
    {
        $row = static fn(string $name, string $table, string $column, string $referenced, string $delete, string $update): array => [
            'name' => $name,
            'table_schema' => 'dbo',
            'table_name' => $table,
            'column_name' => $column,
            'referenced_schema' => 'dbo',
            'referenced_table' => $referenced,
            'referenced_column' => 'name',
            'on_delete' => $delete,
            'on_update' => $update,
            'is_not_trusted' => '0',
            'is_disabled' => '0',
            'column_count' => '1',
        ];

        return new FakeCatalog(
            tables: [
                '[auth_item]' => ['dbo', 'auth_item'],
                '[auth_item_child]' => ['dbo', 'auth_item_child'],
                '[auth_assignment]' => ['dbo', 'auth_assignment'],
                '[auth_rule]' => ['dbo', 'auth_rule'],
            ],
            foreignKeys: [
                $row('FK_rule', 'auth_item', 'rule_name', 'auth_rule', $ruleDelete, $ruleUpdate),
                $row('FK_parent', 'auth_item_child', 'parent', 'auth_item', 'CASCADE', 'CASCADE'),
                $row('FK_child', 'auth_item_child', 'child', 'auth_item', 'NO_ACTION', 'NO_ACTION'),
                $row('FK_item', 'auth_assignment', 'item_name', 'auth_item', 'CASCADE', 'CASCADE'),
            ],
            triggers: $triggers,
        );
    }

    private static function sessionCatalog(string $type): FakeCatalog
    {
        return new FakeCatalog(
            tables: ['[session]' => ['dbo', 'session']],
            columns: [
                '[dbo].[session]' => [['name' => 'data', 'type_name' => $type, 'max_length' => '-1', 'is_nullable' => '1']],
            ],
        );
    }

    private function upgrade(FakeCatalog $catalog, RecordingExecutor $executor): MssqlUpgrade
    {
        $this->messages = [];

        return new MssqlUpgrade(
            $catalog,
            $executor,
            function (string $message): void {
                $this->messages[] = $message;
            },
        );
    }
}
