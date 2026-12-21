<?php

declare(strict_types=1);

namespace yii\leap\mssql;

use yii\leap\db\Row;
use yii\leap\db\Statement;

use function implode;

/**
 * Builds the SQL Server catalog queries that the runtime diagnostic and the migrations share, and reads their rows.
 *
 * Every table name is bound as a value and resolved by `OBJECT_ID()`, so the queries see the tables that SQL Server
 * resolves for the connected user, including a non-default schema.
 */
final class Catalog
{
    /**
     * Returns the query for the columns of `$table`, in declaration order.
     */
    public static function columnQuery(TableName $table): Statement
    {
        return new Statement(
            <<<'SQL'
            SELECT [c].[name], TYPE_NAME([c].[user_type_id]) AS [type_name], [c].[max_length], [c].[is_nullable]
            FROM [sys].[columns] AS [c]
            WHERE [c].[object_id] = OBJECT_ID(:table, N'U')
            ORDER BY [c].[column_id]
            SQL,
            [':table' => $table->quoted()],
        );
    }

    /**
     * Returns the query for the foreign keys declared by the tables `$tables`, one row per constraint column.
     *
     * @param non-empty-list<TableName> $tables
     */
    public static function foreignKeyQuery(array $tables): Statement
    {
        $params = [];
        $placeholders = [];

        foreach ($tables as $index => $table) {
            $params[":table$index"] = $table->quoted();
            $placeholders[] = "OBJECT_ID(:table$index, N'U')";
        }

        $list = implode(', ', $placeholders);

        return new Statement(
            <<<SQL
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
            WHERE [fk].[parent_object_id] IN ($list)
            ORDER BY [fk].[name]
            SQL,
            $params,
        );
    }

    /**
     * Returns the query that resolves the raw table name `$rawName` (as Yii resolves it, prefix applied) to its
     * schema and name; it returns no row when the table does not exist in the database of the connection.
     *
     * A name that carries another database returns no row either: object IDs are unique per database only, so the
     * ID of a table in another database would name an unrelated table of this one.
     */
    public static function tableQuery(string $rawName): Statement
    {
        return new Statement(
            <<<'SQL'
            SELECT OBJECT_SCHEMA_NAME([t].[id]) AS [schema_name], OBJECT_NAME([t].[id]) AS [table_name]
            FROM (
                SELECT OBJECT_ID([n].[name], N'U') AS [id]
                FROM (SELECT :name AS [name]) AS [n]
                WHERE PARSENAME([n].[name], 3) IS NULL OR PARSENAME([n].[name], 3) = DB_NAME()
            ) AS [t]
            WHERE [t].[id] IS NOT NULL
            SQL,
            [':name' => Identifier::objectName($rawName)],
        );
    }

    /**
     * Returns the columns read from the rows of {@see columnQuery()}.
     *
     * @param list<array<string, mixed>> $rows
     *
     * @return list<Column>
     */
    public static function toColumns(array $rows): array
    {
        $columns = [];

        foreach ($rows as $row) {
            $columns[] = new Column(
                Row::string($row, 'name'),
                Row::string($row, 'type_name'),
                Row::int($row, 'max_length'),
                Row::flag($row, 'is_nullable'),
            );
        }

        return $columns;
    }

    /**
     * Returns the single-column foreign keys read from the rows of {@see foreignKeyQuery()}; constraints over several
     * columns are left out.
     *
     * @param list<array<string, mixed>> $rows
     *
     * @return list<ForeignKey>
     */
    public static function toForeignKeys(array $rows): array
    {
        $foreignKeys = [];

        foreach ($rows as $row) {
            if (Row::int($row, 'column_count') === 1) {
                $foreignKeys[] = new ForeignKey(
                    Row::string($row, 'name'),
                    new TableName(Row::string($row, 'table_schema'), Row::string($row, 'table_name')),
                    Row::string($row, 'column_name'),
                    new TableName(Row::string($row, 'referenced_schema'), Row::string($row, 'referenced_table')),
                    Row::string($row, 'referenced_column'),
                    Row::string($row, 'on_delete'),
                    Row::string($row, 'on_update'),
                    !Row::flag($row, 'is_not_trusted'),
                    !Row::flag($row, 'is_disabled'),
                );
            }
        }

        return $foreignKeys;
    }

    /**
     * Returns the table read from the rows of {@see tableQuery()}, or `null` when the table does not exist.
     *
     * @param list<array<string, mixed>> $rows
     */
    public static function toTableName(array $rows): TableName|null
    {
        foreach ($rows as $row) {
            return new TableName(Row::string($row, 'schema_name'), Row::string($row, 'table_name'));
        }

        return null;
    }

    /**
     * Returns the triggers read from the rows of {@see triggerQuery()}.
     *
     * @param list<array<string, mixed>> $rows
     *
     * @return list<Trigger>
     */
    public static function toTriggers(array $rows): array
    {
        $triggers = [];

        foreach ($rows as $row) {
            $triggers[] = new Trigger(
                Row::string($row, 'schema_name'),
                Row::string($row, 'name'),
                Row::flag($row, 'is_instead_of_trigger'),
            );
        }

        return $triggers;
    }

    /**
     * Returns the query for the DML triggers of `$table`.
     */
    public static function triggerQuery(TableName $table): Statement
    {
        return new Statement(
            <<<'SQL'
            SELECT OBJECT_SCHEMA_NAME([tr].[object_id]) AS [schema_name], [tr].[name], [tr].[is_instead_of_trigger]
            FROM [sys].[triggers] AS [tr]
            WHERE [tr].[parent_id] = OBJECT_ID(:table, N'U')
            ORDER BY [tr].[name]
            SQL,
            [':table' => $table->quoted()],
        );
    }
}
