<?php

declare(strict_types=1);

namespace yii\leap\tests\mssql;

use PHPUnit\Framework\TestCase;
use yii\leap\mssql\Catalog;
use yii\leap\mssql\Column;
use yii\leap\mssql\ForeignKey;
use yii\leap\mssql\TableName;
use yii\leap\mssql\Trigger;

/**
 * Unit tests for the queries and row readers of {@see Catalog}; the SQL Server integration tests run the same queries
 * against a server.
 */
final class CatalogTest extends TestCase
{
    public function testColumnQueryBindsTheQuotedTable(): void
    {
        $statement = Catalog::columnQuery(new TableName('app', 'se]ssion'));

        self::assertSame(
            <<<'SQL'
            SELECT [c].[name], TYPE_NAME([c].[user_type_id]) AS [type_name], [c].[max_length], [c].[is_nullable]
            FROM [sys].[columns] AS [c]
            WHERE [c].[object_id] = OBJECT_ID(:table, N'U')
            ORDER BY [c].[column_id]
            SQL,
            $statement->sql,
            'Column query text.',
        );
        self::assertSame([':table' => '[app].[se]]ssion]'], $statement->params, 'The table must be bound, quoted.');
    }

    public function testForeignKeyQueryBindsEveryTable(): void
    {
        $statement = Catalog::foreignKeyQuery([new TableName('dbo', 'auth_item'), new TableName('dbo', 'auth_item_child')]);

        self::assertSame(
            <<<'SQL'
            SELECT [fk].[name],
                OBJECT_SCHEMA_NAME([fk].[parent_object_id]) AS [table_schema],
                OBJECT_NAME([fk].[parent_object_id]) AS [table_name],
                COL_NAME([fkc].[parent_object_id], [fkc].[parent_column_id]) AS [column_name],
                OBJECT_SCHEMA_NAME([fk].[referenced_object_id]) AS [referenced_schema],
                OBJECT_NAME([fk].[referenced_object_id]) AS [referenced_table],
                COL_NAME([fkc].[referenced_object_id], [fkc].[referenced_column_id]) AS [referenced_column],
                [fk].[delete_referential_action_desc] AS [on_delete],
                [fk].[update_referential_action_desc] AS [on_update],
                [fk].[is_not_trusted],
                [fk].[is_disabled],
                COUNT(*) OVER (PARTITION BY [fk].[object_id]) AS [column_count]
            FROM [sys].[foreign_keys] AS [fk]
            INNER JOIN [sys].[foreign_key_columns] AS [fkc] ON [fkc].[constraint_object_id] = [fk].[object_id]
            WHERE [fk].[parent_object_id] IN (OBJECT_ID(:table0, N'U'), OBJECT_ID(:table1, N'U'))
            ORDER BY [fk].[name]
            SQL,
            $statement->sql,
            'Foreign key query text.',
        );
        self::assertSame(
            [':table0' => '[dbo].[auth_item]', ':table1' => '[dbo].[auth_item_child]'],
            $statement->params,
            'One placeholder per table.',
        );
    }

    public function testTableQueryBindsTheObjectName(): void
    {
        $statement = Catalog::tableQuery('rbac.auth_item');

        self::assertSame(
            <<<'SQL'
            SELECT OBJECT_SCHEMA_NAME([t].[id]) AS [schema_name], OBJECT_NAME([t].[id]) AS [table_name]
            FROM (
                SELECT OBJECT_ID([n].[name], N'U') AS [id]
                FROM (SELECT :name AS [name]) AS [n]
                WHERE PARSENAME([n].[name], 3) IS NULL OR PARSENAME([n].[name], 3) = DB_NAME()
            ) AS [t]
            WHERE [t].[id] IS NOT NULL
            SQL,
            $statement->sql,
            'Table query text.',
        );
        self::assertSame([':name' => '[rbac].[auth_item]'], $statement->params, 'The raw name must be bound, quoted.');
    }

    public function testToColumnsReadsDriverValues(): void
    {
        self::assertEquals(
            [new Column('data', 'nvarchar', -1, true), new Column('id', 'int', 4, false)],
            Catalog::toColumns(
                [
                    ['name' => 'data', 'type_name' => 'nvarchar', 'max_length' => '-1', 'is_nullable' => '1'],
                    ['name' => 'id', 'type_name' => 'int', 'max_length' => 4, 'is_nullable' => 0],
                ],
            ),
            'Strings and integers must be read alike.',
        );
    }

    public function testToForeignKeysSkipsCompositeConstraints(): void
    {
        $row = [
            'name' => 'FK_child',
            'table_schema' => 'dbo',
            'table_name' => 'auth_item_child',
            'column_name' => 'child',
            'referenced_schema' => 'dbo',
            'referenced_table' => 'auth_item',
            'referenced_column' => 'name',
            'on_delete' => 'NO_ACTION',
            'on_update' => 'CASCADE',
            'is_not_trusted' => '1',
            'is_disabled' => '0',
            'column_count' => '1',
        ];

        self::assertEquals(
            [
                new ForeignKey(
                    'FK_child',
                    new TableName('dbo', 'auth_item_child'),
                    'child',
                    new TableName('dbo', 'auth_item'),
                    'name',
                    'NO_ACTION',
                    'CASCADE',
                    false,
                    true,
                ),
            ],
            Catalog::toForeignKeys([$row, ['column_count' => 2, 'name' => 'FK_pair'] + $row]),
            'Only single-column keys, with trust and state inverted from the catalog flags.',
        );
    }

    public function testToTableNameReadsTheFirstRow(): void
    {
        self::assertEquals(
            new TableName('rbac', 'auth_item'),
            Catalog::toTableName([['schema_name' => 'rbac', 'table_name' => 'auth_item']]),
            'Schema and name must come from the row.',
        );
        self::assertNull(Catalog::toTableName([]), "No row means 'null'.");
    }

    public function testToTriggersReadsTheInsteadOfFlag(): void
    {
        self::assertEquals(
            [new Trigger('dbo', 'trigger_auth_item_child', true), new Trigger('dbo', 'audit', false)],
            Catalog::toTriggers(
                [
                    ['schema_name' => 'dbo', 'name' => 'trigger_auth_item_child', 'is_instead_of_trigger' => 1],
                    ['schema_name' => 'dbo', 'name' => 'audit', 'is_instead_of_trigger' => '0'],
                ],
            ),
            'Each row is one trigger.',
        );
        self::assertSame('[dbo].[audit]', (new Trigger('dbo', 'audit', false))->quoted(), 'Two-part quoted name.');
    }

    public function testTriggerQueryBindsTheItemTable(): void
    {
        $statement = Catalog::triggerQuery(new TableName('dbo', 'auth_item'));

        self::assertSame(
            <<<'SQL'
            SELECT OBJECT_SCHEMA_NAME([tr].[object_id]) AS [schema_name], [tr].[name], [tr].[is_instead_of_trigger]
            FROM [sys].[triggers] AS [tr]
            WHERE [tr].[parent_id] = OBJECT_ID(:table, N'U')
            ORDER BY [tr].[name]
            SQL,
            $statement->sql,
            'Trigger query text.',
        );
        self::assertSame([':table' => '[dbo].[auth_item]'], $statement->params, 'The table must be bound, quoted.');
    }
}
