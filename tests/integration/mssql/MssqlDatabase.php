<?php

declare(strict_types=1);

namespace yii\leap\tests\integration\mssql;

use RuntimeException;
use yii\console\Application;
use yii\db\Connection;
use yii\db\Migration;
use yii\leap\tests\support\yii\YiiApplication;
use yii\rbac\DbManager;
use yii\web\DbSession;

use function dirname;
use function getenv;
use function implode;
use function is_string;
use function ob_end_clean;
use function ob_start;
use function sprintf;
use function strlen;

/**
 * Prepares the SQL Server database of the integration tests: the connection, the legacy schema that the Yii 2.0.55
 * migrations create, and the schema that the Yii 22.0 migrations create.
 *
 * The connection comes from `LEAP_TEST_MSSQL_DSN`, `LEAP_TEST_MSSQL_USERNAME` and `LEAP_TEST_MSSQL_PASSWORD`, with the
 * defaults of the SQL Server service of the shared CI workflow. The database must be a dedicated one: {@see reset()}
 * drops the RBAC and session tables of the schemas `dbo`, `rbac`, `web` and `fresh`.
 */
final class MssqlDatabase
{
    /**
     * Tables that {@see reset()} drops, in dependency order.
     */
    private const array TABLES = [
        'auth_assignment',
        'auth_item_child',
        'auth_item',
        'auth_rule',
        'x_auth_assignment',
        'x_auth_item_child',
        'x_auth_item',
        'x_auth_rule',
        'session',
        'sessions',
        'x_session',
    ];

    /**
     * Returns a console application whose `db`, `authManager` and `session` use the test database.
     *
     * @param array<string, mixed> $authManager Extra `DbManager` configuration (tables, prefix through `db`).
     * @param array<string, mixed> $db Extra connection configuration.
     */
    public static function application(array $authManager = [], array $db = []): Application
    {
        return YiiApplication::create(
            [
                'components' => [
                    'db' => [
                        'class' => Connection::class,
                        'dsn' => self::env('DSN', 'sqlsrv:Server=127.0.0.1,1433;Database=yiitest;Encrypt=no;TrustServerCertificate=yes'),
                        'username' => self::env('USERNAME', 'SA'),
                        'password' => self::env('PASSWORD', 'YourStrong!Passw0rd'),
                        ...$db,
                    ],
                    'authManager' => ['class' => DbManager::class, ...$authManager],
                    'session' => ['class' => DbSession::class],
                ],
            ],
        );
    }

    /**
     * Creates the RBAC and session tables with the Yii 22.0 migrations in the schema `fresh`, as transcribed from
     * `framework/rbac/migrations/m140506_102106_rbac_init.php` and `framework/web/migrations/m160313_153426_session_init.php`
     * of the 22.0 branch (`e48396602`): native actions on every foreign key except `auth_item_child.child`, no trigger,
     * `varbinary(max)` session data. The two later RBAC migrations are unchanged on 22.0 and run from the installed
     * framework.
     */
    public static function createFresh22Schema(Application $app): void
    {
        $db = self::db($app);
        $db->createCommand("IF SCHEMA_ID(N'fresh') IS NULL EXEC (N'CREATE SCHEMA [fresh]')")->execute();
        $manager = self::manager($app);
        $manager->itemTable = 'fresh.auth_item';
        $manager->itemChildTable = 'fresh.auth_item_child';
        $manager->assignmentTable = 'fresh.auth_assignment';
        $manager->ruleTable = 'fresh.auth_rule';
        $migration = new Migration(['db' => $db, 'compact' => true]);

        ob_start();
        $migration->createTable(
            $manager->ruleTable,
            [
                'name' => $migration->string(64)->notNull(),
                'data' => $migration->binary(),
                'created_at' => $migration->integer(),
                'updated_at' => $migration->integer(),
                'PRIMARY KEY ([[name]])',
            ],
        );
        $migration->createTable(
            $manager->itemTable,
            [
                'name' => $migration->string(64)->notNull(),
                'type' => $migration->smallInteger()->notNull(),
                'description' => $migration->text(),
                'rule_name' => $migration->string(64),
                'data' => $migration->binary(),
                'created_at' => $migration->integer(),
                'updated_at' => $migration->integer(),
                'PRIMARY KEY ([[name]])',
                "FOREIGN KEY ([[rule_name]]) REFERENCES {$manager->ruleTable} ([[name]]) ON DELETE SET NULL ON UPDATE CASCADE",
            ],
        );
        $migration->createIndex('idx-auth_item-type', $manager->itemTable, 'type');
        $migration->createTable(
            $manager->itemChildTable,
            [
                'parent' => $migration->string(64)->notNull(),
                'child' => $migration->string(64)->notNull(),
                'PRIMARY KEY ([[parent]], [[child]])',
                "FOREIGN KEY ([[parent]]) REFERENCES {$manager->itemTable} ([[name]]) ON DELETE CASCADE ON UPDATE CASCADE",
                "FOREIGN KEY ([[child]]) REFERENCES {$manager->itemTable} ([[name]])",
            ],
        );
        $migration->createTable(
            $manager->assignmentTable,
            [
                'item_name' => $migration->string(64)->notNull(),
                'user_id' => $migration->string(64)->notNull(),
                'created_at' => $migration->integer(),
                'PRIMARY KEY ([[item_name]], [[user_id]])',
                "FOREIGN KEY ([[item_name]]) REFERENCES {$manager->itemTable} ([[name]]) ON DELETE CASCADE ON UPDATE CASCADE",
            ],
        );
        self::runFrameworkMigration('rbac', 'm170907_052038_rbac_add_index_on_auth_assignment_user_id', $db);
        self::runFrameworkMigration('rbac', 'm180523_151638_rbac_updates_indexes_without_prefix', $db);
        $migration->createTable(
            'fresh.session',
            [
                'id' => $migration->string()->notNull(),
                'expire' => $migration->integer(),
                'data' => $migration->binary(),
                'PRIMARY KEY ([[id]])',
            ],
        );
        ob_end_clean();
    }

    /**
     * Creates the RBAC and session tables with the Yii 2.0.55 migrations, as an application on Yii 2.0.x has them:
     * foreign keys without actions and the `INSTEAD OF` triggers of `m200409_110543_rbac_update_mssql_trigger`.
     */
    public static function createLegacySchema(Application $app): void
    {
        $db = self::db($app);

        ob_start();
        foreach (
            [
                'm140506_102106_rbac_init',
                'm170907_052038_rbac_add_index_on_auth_assignment_user_id',
                'm180523_151638_rbac_updates_indexes_without_prefix',
                'm200409_110543_rbac_update_mssql_trigger',
            ] as $name
        ) {
            self::runFrameworkMigration('rbac', $name, $db);
        }

        self::runFrameworkMigration('web', 'm160313_153426_session_init', $db);
        ob_end_clean();
    }

    public static function db(Application $app): Connection
    {
        $db = $app->get('db');

        return $db instanceof Connection ? $db : throw new RuntimeException('No test connection.');
    }

    public static function manager(Application $app): DbManager
    {
        $manager = $app->get('authManager');

        return $manager instanceof DbManager ? $manager : throw new RuntimeException('No DbManager.');
    }

    /**
     * Drops the tables and schemas that the tests create.
     */
    public static function reset(Application $app): void
    {
        $db = self::db($app);
        $schemas = "N'dbo', N'rbac', N'web', N'fresh'";
        $tables = "N'" . implode("', N'", self::TABLES) . "'";

        $db->createCommand(
            <<<SQL
            DECLARE @sql nvarchar(max) = N'';
            SELECT @sql += N'DROP TRIGGER ' + QUOTENAME(OBJECT_SCHEMA_NAME([object_id])) + N'.' + QUOTENAME([name]) + N';'
            FROM [sys].[triggers] WHERE OBJECT_NAME([parent_id]) IN ($tables);
            SELECT @sql += N'ALTER TABLE ' + QUOTENAME(OBJECT_SCHEMA_NAME([parent_object_id])) + N'.'
                + QUOTENAME(OBJECT_NAME([parent_object_id])) + N' DROP CONSTRAINT ' + QUOTENAME([name]) + N';'
            FROM [sys].[foreign_keys] WHERE OBJECT_NAME([parent_object_id]) IN ($tables);
            SELECT @sql += N'DROP TABLE ' + QUOTENAME(SCHEMA_NAME([schema_id])) + N'.' + QUOTENAME([name]) + N';'
            FROM [sys].[tables] WHERE [name] IN ($tables) AND SCHEMA_NAME([schema_id]) IN ($schemas);
            EXEC sp_executesql @sql;
            IF SCHEMA_ID(N'rbac') IS NOT NULL EXEC (N'DROP SCHEMA [rbac]');
            IF SCHEMA_ID(N'web') IS NOT NULL EXEC (N'DROP SCHEMA [web]');
            IF SCHEMA_ID(N'fresh') IS NOT NULL EXEC (N'DROP SCHEMA [fresh]');
            SQL,
        )->execute();
    }

    /**
     * Returns the RBAC and session schema of `$schema`, without names that SQL Server generates (constraints and
     * primary keys) and without table prefixes: columns in order, indexes, foreign keys with their actions and trust,
     * and triggers.
     *
     * @return array{columns: array<mixed>, indexes: array<mixed>, foreign_keys: array<mixed>, triggers: array<mixed>}
     */
    public static function snapshot(Connection $db, string $schema, string $prefix = ''): array
    {
        $params = [];
        $table = 'SUBSTRING(OBJECT_NAME(%s), ' . (strlen($prefix) + 1) . ', 128)';
        $owned = 'OBJECT_SCHEMA_NAME(%s) = ' . $db->quoteValue($schema);

        return [
            'columns' => $db->createCommand(
                'SELECT ' . sprintf($table, '[c].[object_id]') . ' AS [table], [c].[name], TYPE_NAME([c].[user_type_id]) AS [type], '
                . '[c].[max_length], [c].[is_nullable] FROM [sys].[columns] AS [c] '
                . 'WHERE ' . sprintf($owned, '[c].[object_id]') . ' AND OBJECTPROPERTY([c].[object_id], N\'IsUserTable\') = 1 '
                . 'ORDER BY [table], [c].[column_id]',
                $params,
            )->queryAll(),
            'indexes' => $db->createCommand(
                'SELECT ' . sprintf($table, '[i].[object_id]') . ' AS [table], CASE WHEN [i].[is_primary_key] = 1 THEN N\'PK\' ELSE [i].[name] END AS [name], '
                . '[i].[is_unique], [i].[type_desc], STRING_AGG(COL_NAME([ic].[object_id], [ic].[column_id]), \',\') '
                . 'WITHIN GROUP (ORDER BY [ic].[key_ordinal]) AS [columns] FROM [sys].[indexes] AS [i] '
                . 'INNER JOIN [sys].[index_columns] AS [ic] ON [ic].[object_id] = [i].[object_id] AND [ic].[index_id] = [i].[index_id] '
                . 'WHERE ' . sprintf($owned, '[i].[object_id]') . ' AND OBJECTPROPERTY([i].[object_id], N\'IsUserTable\') = 1 '
                . 'GROUP BY [i].[object_id], [i].[name], [i].[is_primary_key], [i].[is_unique], [i].[type_desc] '
                . 'ORDER BY [table], [columns]',
                $params,
            )->queryAll(),
            'foreign_keys' => $db->createCommand(
                'SELECT ' . sprintf($table, '[fk].[parent_object_id]') . ' AS [table], '
                . 'COL_NAME([fkc].[parent_object_id], [fkc].[parent_column_id]) AS [column], '
                . sprintf($table, '[fk].[referenced_object_id]') . ' AS [referenced_table], '
                . '[fk].[delete_referential_action_desc] AS [on_delete], [fk].[update_referential_action_desc] AS [on_update], '
                . '[fk].[is_not_trusted], [fk].[is_disabled] FROM [sys].[foreign_keys] AS [fk] '
                . 'INNER JOIN [sys].[foreign_key_columns] AS [fkc] ON [fkc].[constraint_object_id] = [fk].[object_id] '
                . 'WHERE ' . sprintf($owned, '[fk].[parent_object_id]') . ' ORDER BY [table], [column]',
                $params,
            )->queryAll(),
            'triggers' => $db->createCommand(
                'SELECT [tr].[name] FROM [sys].[triggers] AS [tr] WHERE ' . sprintf($owned, '[tr].[parent_id]'),
                $params,
            )->queryAll(),
        ];
    }

    private static function env(string $name, string $default): string
    {
        $value = getenv("LEAP_TEST_MSSQL_$name");

        return is_string($value) && $value !== '' ? $value : $default;
    }

    private static function runFrameworkMigration(string $directory, string $name, Connection $db): void
    {
        require_once dirname(__DIR__, 3) . "/vendor/yiisoft/yii2/$directory/migrations/$name.php";

        $migration = new $name(['db' => $db, 'compact' => true]);

        if ($migration instanceof Migration && $migration->up() === false) {
            throw new RuntimeException("Framework migration $name failed.");
        }
    }
}
