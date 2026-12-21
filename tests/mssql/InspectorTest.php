<?php

declare(strict_types=1);

namespace yii\leap\tests\mssql;

use PHPUnit\Framework\TestCase;
use yii\leap\mssql\Inspector;
use yii\leap\mssql\RbacFinding;
use yii\leap\mssql\RbacIssue;
use yii\leap\mssql\RbacTableNames;
use yii\leap\mssql\SessionState;
use yii\leap\tests\support\ListItem;
use yii\leap\tests\support\yii\FakeCatalog;

use function array_map;

/**
 * Unit tests for the catalog reads of {@see Inspector}, on a catalog held in memory.
 */
final class InspectorTest extends TestCase
{
    public function testRbacReadsKeysOfTheReferencingTablesAndTriggersOfTheItemTable(): void
    {
        $catalog = new FakeCatalog(
            tables: [
                '[auth_item]' => ['dbo', 'auth_item'],
                '[auth_item_child]' => ['dbo', 'auth_item_child'],
                '[auth_assignment]' => ['dbo', 'auth_assignment'],
                '[auth_rule]' => ['dbo', 'auth_rule'],
            ],
            triggers: [['schema_name' => 'dbo', 'name' => 'trigger_auth_item_child', 'is_instead_of_trigger' => '1']],
        );

        $plan = (new Inspector($catalog))->rbac(self::names());

        self::assertSame(RbacIssue::LegacyTrigger, ListItem::at($plan->findings, 0)->issue, 'Triggers are read.');
        self::assertSame(
            [':table0' => '[dbo].[auth_item]', ':table1' => '[dbo].[auth_item_child]', ':table2' => '[dbo].[auth_assignment]'],
            ListItem::at($catalog->queries, 4)->params,
            'Keys are read for the three referencing tables, resolved.',
        );
        self::assertSame([':table' => '[dbo].[auth_item]'], ListItem::at($catalog->queries, 5)->params, 'Triggers of the item table.');
        self::assertCount(6, $catalog->queries, 'Four lookups, one key query, one trigger query.');
    }

    public function testRbacWithOnlyTheRuleTableSkipsTheKeyQuery(): void
    {
        $catalog = new FakeCatalog(tables: ['[auth_rule]' => ['dbo', 'auth_rule']]);

        (new Inspector($catalog))->rbac(self::names());

        self::assertCount(4, $catalog->queries, 'No referencing table, no key query.');
    }

    public function testRbacWithoutTablesQueriesOnlyTheirNames(): void
    {
        $catalog = new FakeCatalog();

        $plan = (new Inspector($catalog))->rbac(self::names());

        self::assertSame(
            [RbacIssue::MissingTable, RbacIssue::MissingTable, RbacIssue::MissingTable, RbacIssue::MissingTable],
            array_map(static fn(RbacFinding $finding): RbacIssue => $finding->issue, $plan->findings),
            'Every table is missing.',
        );
        self::assertCount(4, $catalog->queries, 'No key or trigger query.');
    }

    public function testRbacWithoutTheItemTableSkipsTheTriggerQuery(): void
    {
        $catalog = new FakeCatalog(tables: ['[auth_assignment]' => ['dbo', 'auth_assignment']]);

        (new Inspector($catalog))->rbac(self::names());

        self::assertCount(5, $catalog->queries, 'One key query, no trigger query.');
        self::assertSame([':table0' => '[dbo].[auth_assignment]'], ListItem::at($catalog->queries, 4)->params, 'Only the existing table.');
    }

    public function testSessionReadsTheColumnsOfTheResolvedTable(): void
    {
        $catalog = new FakeCatalog(
            tables: ['[app].[session]' => ['app', 'session']],
            columns: [
                '[app].[session]' => [
                    ['name' => 'data', 'type_name' => 'nvarchar', 'max_length' => '-1', 'is_nullable' => '1'],
                ],
            ],
        );

        $plan = (new Inspector($catalog))->session('app.session');

        self::assertSame(SessionState::ConvertText, $plan->state, 'Columns of the resolved table are read.');
    }

    public function testSessionWithoutTableSkipsTheColumnQuery(): void
    {
        $catalog = new FakeCatalog();

        $plan = (new Inspector($catalog))->session('session');

        self::assertSame(SessionState::MissingTable, $plan->state, 'Missing table.');
        self::assertCount(1, $catalog->queries, 'Only the table lookup.');
    }

    private static function names(): RbacTableNames
    {
        return new RbacTableNames('auth_item', 'auth_item_child', 'auth_assignment', 'auth_rule');
    }
}
