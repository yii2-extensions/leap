<?php

declare(strict_types=1);

namespace yii\leap\tests\diagnostic;

use PHPUnit\Framework\TestCase;
use yii\leap\db\Statement;
use yii\leap\diagnostic\CharsetCheck;
use yii\leap\diagnostic\Result;
use yii\leap\diagnostic\Status;
use yii\leap\tests\support\ListItem;

/**
 * Unit tests for {@see CharsetCheck}.
 */
final class CharsetCheckTest extends TestCase
{
    public function testCollationQueryKeepsTheRestOfTheNameAsTable(): void
    {
        self::assertSame(
            [':schema' => 'app', ':table' => 'log.archive'],
            CharsetCheck::collationQuery('app.log.archive')->params,
            'Only the first dot separates the schema.',
        );
    }
    public function testCollationQueryOfASchemaQualifiedTable(): void
    {
        self::assertEquals(
            new Statement(
                'SELECT TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA = :schema AND TABLE_NAME = :table',
                [':schema' => 'app', ':table' => 'session'],
            ),
            CharsetCheck::collationQuery('app.session'),
            'Schema bound.',
        );
    }

    public function testCollationQueryOfTheConnectedDatabase(): void
    {
        self::assertEquals(
            new Statement(
                'SELECT TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table',
                [':table' => 'session'],
            ),
            CharsetCheck::collationQuery('session'),
            'Connected database.',
        );
    }

    public function testEffectiveCharsetFollowsYii22(): void
    {
        self::assertSame('latin1', CharsetCheck::effectiveCharset('latin1', 'mysql:host=db;charset=utf8'), 'Property first.');
        self::assertSame('utf8', CharsetCheck::effectiveCharset(null, 'mysql:host=db;CHARSET=utf8;port=3306'), 'Then the DSN.');
        self::assertSame('utf8mb4', CharsetCheck::effectiveCharset(null, 'mysql:host=db'), 'Then utf8mb4.');
    }

    public function testQuotedNameOfASchemaQualifiedTable(): void
    {
        $results = CharsetCheck::run('db', 'utf8mb4', [['table' => 'app.ses`sion', 'purpose' => 'session', 'collation' => 'utf8_general_ci']]);

        self::assertStringEndsWith('ALTER TABLE `app`.`ses``sion` CONVERT TO CHARACTER SET utf8mb4;', ListItem::at($results, 0)->action, 'Each part quoted.');
    }

    public function testQuotedNameSplitsOnlyTheSchema(): void
    {
        $results = CharsetCheck::run('db', 'utf8mb4', [['table' => 'app.log.archive', 'purpose' => 'log', 'collation' => 'latin1_bin']]);

        self::assertStringEndsWith(
            'ALTER TABLE `app`.`log.archive` CONVERT TO CHARACTER SET utf8mb4;',
            ListItem::at($results, 0)->action,
            'The table part keeps its dots, as in the collation query.',
        );
    }

    public function testRunReportsEachTable(): void
    {
        self::assertEquals(
            [
                new Result(
                    'mysql-charset',
                    'session table session (db)',
                    Status::Info,
                    'utf8mb3 (collation utf8mb3_unicode_ci)',
                    'utf8mb4 (optional)',
                    'optionally align the table with the connection after reviewing column and index sizes: ALTER TABLE '
                    . '`session` CONVERT TO CHARACTER SET utf8mb4;',
                ),
                new Result(
                    'mysql-charset',
                    'cache table app.ca`che (db)',
                    Status::Pass,
                    'utf8mb4 (collation utf8mb4_0900_ai_ci)',
                    'utf8mb4',
                    'none.',
                ),
                Result::skipped('mysql-charset', 'log table log (db)', 'table not found'),
                new Result('mysql-charset', 'RBAC table auth_item (db)', Status::Info, 'binary (collation binary)', 'utf8mb4 (optional)', 'optionally align the table with the connection after reviewing column and index sizes: ALTER TABLE `auth_item` CONVERT TO CHARACTER SET utf8mb4;'),
            ],
            CharsetCheck::run(
                'db',
                'utf8mb4',
                [
                    ['table' => 'session', 'purpose' => 'session', 'collation' => 'utf8mb3_unicode_ci'],
                    ['table' => 'app.ca`che', 'purpose' => 'cache', 'collation' => 'utf8mb4_0900_ai_ci'],
                    ['table' => 'log', 'purpose' => 'log', 'collation' => null],
                    ['table' => 'auth_item', 'purpose' => 'RBAC', 'collation' => 'binary'],
                ],
            ),
            'One result per table.',
        );
    }

    public function testUtf8AliasMatchesUtf8mb3(): void
    {
        $results = CharsetCheck::run('db', 'UTF8', [['table' => 'session', 'purpose' => 'session', 'collation' => 'utf8mb3_general_ci']]);

        self::assertSame(Status::Pass, ListItem::at($results, 0)->status, 'utf8 is utf8mb3.');
    }
}
