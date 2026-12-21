<?php

declare(strict_types=1);

namespace yii\leap\tests\mssql;

use PHPUnit\Framework\TestCase;
use yii\leap\db\Statement;
use yii\leap\mssql\ForeignKey;
use yii\leap\mssql\RbacFinding;
use yii\leap\mssql\RbacIssue;
use yii\leap\mssql\RbacPlan;
use yii\leap\mssql\RbacTableNames;
use yii\leap\mssql\TableName;
use yii\leap\mssql\Trigger;
use yii\leap\tests\support\ListItem;

use function array_filter;
use function array_map;
use function array_values;
use function str_contains;

/**
 * Unit tests for the decisions and statements of {@see RbacPlan}.
 */
final class RbacPlanTest extends TestCase
{
    public function testChildKeyLosesItsActionsBeforeParentKeyGainsCascades(): void
    {
        $foreignKeys = self::migratedForeignKeys();
        $foreignKeys[1] = self::foreignKey('dbo', 'FK_parent', 'auth_item_child', 'parent', 'auth_item', 'NO_ACTION', 'NO_ACTION');
        $foreignKeys[2] = self::foreignKey('dbo', 'FK_child', 'auth_item_child', 'child', 'auth_item', 'CASCADE', 'CASCADE');

        $plan = RbacPlan::for(self::names(''), self::tables('dbo', ''), array_values($foreignKeys), []);

        self::assertSame(
            [
                'ALTER TABLE [dbo].[auth_item_child] DROP CONSTRAINT [FK_child]',
                'ALTER TABLE [dbo].[auth_item_child] ADD CONSTRAINT [FK_child] FOREIGN KEY ([child]) '
                . 'REFERENCES [dbo].[auth_item] ([name])',
                'ALTER TABLE [dbo].[auth_item_child] DROP CONSTRAINT [FK_parent]',
                'ALTER TABLE [dbo].[auth_item_child] ADD CONSTRAINT [FK_parent] FOREIGN KEY ([parent]) '
                . 'REFERENCES [dbo].[auth_item] ([name]) ON DELETE CASCADE ON UPDATE CASCADE',
            ],
            array_map(static fn(Statement $statement): string => $statement->sql, $plan->statements()),
            'Order: the key without actions first.',
        );
        self::assertSame(
            '[dbo].[auth_item_child].[parent]',
            ListItem::at($plan->findings, 1)->subject,
            'Findings keep the order of the Yii 22.0 schema.',
        );
    }
    public function testDisabledKeyIsCheckedAgain(): void
    {
        $foreignKeys = self::migratedForeignKeys();
        $foreignKeys[0] = self::foreignKey('dbo', 'FK_rule', 'auth_item', 'rule_name', 'auth_rule', 'SET_NULL', 'CASCADE', true, false);

        $plan = RbacPlan::for(self::names(''), self::tables('dbo', ''), $foreignKeys, []);

        self::assertSame(RbacIssue::Untrusted, ListItem::at($plan->findings, 0)->issue, 'A disabled key is not enforced.');
        self::assertEquals(
            [new Statement('ALTER TABLE [dbo].[auth_item] WITH CHECK CHECK CONSTRAINT [FK_rule]')],
            $plan->statements(),
            'Re-check statement.',
        );
    }

    public function testDuplicateKeysAreRecreatedOnce(): void
    {
        $foreignKeys = [
            self::foreignKey('dbo', 'FK_copy', 'auth_item_child', 'parent', 'auth_item', 'NO_ACTION', 'NO_ACTION'),
            ...self::migratedForeignKeys(),
        ];
        $foreignKeys[2] = self::foreignKey('dbo', 'FK_parent', 'auth_item_child', 'parent', 'auth_item', 'CASCADE', 'NO_ACTION');

        $plan = RbacPlan::for(self::names(''), self::tables('dbo', ''), array_values($foreignKeys), []);

        self::assertSame(
            [
                'ALTER TABLE [dbo].[auth_item_child] DROP CONSTRAINT [FK_copy]',
                'ALTER TABLE [dbo].[auth_item_child] DROP CONSTRAINT [FK_parent]',
                'ALTER TABLE [dbo].[auth_item_child] ADD CONSTRAINT [FK_parent] FOREIGN KEY ([parent]) '
                . 'REFERENCES [dbo].[auth_item] ([name]) ON DELETE CASCADE ON UPDATE CASCADE',
            ],
            array_map(static fn(Statement $statement): string => $statement->sql, $plan->statements()),
            'Every wrong key is dropped before the last one is recreated.',
        );

        $lastWrongInDelete = [
            self::foreignKey('dbo', 'FK_first', 'auth_item_child', 'parent', 'auth_item', 'CASCADE', 'NO_ACTION'),
            self::foreignKey('dbo', 'FK_last', 'auth_item_child', 'parent', 'auth_item', 'NO_ACTION', 'CASCADE'),
        ];

        self::assertSame(
            [
                'ALTER TABLE [dbo].[auth_item_child] DROP CONSTRAINT [FK_first]',
                'ALTER TABLE [dbo].[auth_item_child] DROP CONSTRAINT [FK_last]',
                'ALTER TABLE [dbo].[auth_item_child] ADD CONSTRAINT [FK_last] FOREIGN KEY ([parent]) '
                . 'REFERENCES [dbo].[auth_item] ([name]) ON DELETE CASCADE ON UPDATE CASCADE',
            ],
            array_values(
                array_filter(
                    array_map(
                        static fn(Statement $statement): string => $statement->sql,
                        RbacPlan::for(self::names(''), self::tables('dbo', ''), $lastWrongInDelete, [])->statements(),
                    ),
                    static fn(string $sql): bool => str_contains($sql, '[FK_'),
                ),
            ),
            'A key with one wrong action is recreated last, whichever action differs.',
        );

        $satisfiedLater = [
            self::foreignKey('dbo', 'FK_copy', 'auth_item_child', 'parent', 'auth_item', 'CASCADE', 'NO_ACTION'),
            ...self::migratedForeignKeys(),
        ];

        self::assertSame(
            ['ALTER TABLE [dbo].[auth_item_child] DROP CONSTRAINT [FK_copy]'],
            array_map(
                static fn(Statement $statement): string => $statement->sql,
                RbacPlan::for(self::names(''), self::tables('dbo', ''), $satisfiedLater, [])->statements(),
            ),
            'A later key with the required actions also counts.',
        );
    }

    public function testEveryDuplicateKeyIsChecked(): void
    {
        $foreignKeys = self::migratedForeignKeys();
        $foreignKeys[] = self::foreignKey('dbo', 'FK_parent_copy', 'auth_item_child', 'parent', 'auth_item', 'NO_ACTION', 'NO_ACTION');

        $plan = RbacPlan::for(self::names(''), self::tables('dbo', ''), $foreignKeys, []);

        self::assertSame(
            [RbacIssue::Ok, RbacIssue::Ok, RbacIssue::WrongActions, RbacIssue::Ok, RbacIssue::Ok],
            array_map(static fn(RbacFinding $finding): RbacIssue => $finding->issue, $plan->findings),
            'Both keys on the parent column are findings.',
        );
        self::assertEquals(
            [new Statement('ALTER TABLE [dbo].[auth_item_child] DROP CONSTRAINT [FK_parent_copy]')],
            $plan->statements(),
            'A second cascading key would be a second cascade path.',
        );
    }
    public function testLegacySchemaGetsTheStatementsOfYii22(): void
    {
        $plan = RbacPlan::for(
            self::names('app_'),
            self::tables('rbac', 'app_'),
            [
                self::foreignKey('rbac', 'FK_rule', 'app_auth_item', 'rule_name', 'app_auth_rule', 'NO_ACTION', 'NO_ACTION'),
                self::foreignKey('rbac', 'FK_parent', 'app_auth_item_child', 'parent', 'app_auth_item', 'NO_ACTION', 'NO_ACTION'),
                self::foreignKey('rbac', 'FK_child', 'app_auth_item_child', 'child', 'app_auth_item', 'NO_ACTION', 'NO_ACTION', false),
                self::foreignKey('rbac', 'FK_item', 'app_auth_assignment', 'item_name', 'app_auth_item', 'NO_ACTION', 'NO_ACTION'),
            ],
            [
                new Trigger('rbac', 'trigger_auth_item_child', true),
                new Trigger('rbac', 'TRIGGER_DELETE_APP_AUTH_ITEM_CHILD', true),
                new Trigger('rbac', 'trigger_update_app_auth_item_child', true),
                new Trigger('rbac', 'trigger_app_auth_item_child', true),
                new Trigger('rbac', 'audit_auth_item', false),
            ],
        );

        self::assertSame(
            [
                RbacIssue::LegacyTrigger,
                RbacIssue::LegacyTrigger,
                RbacIssue::LegacyTrigger,
                RbacIssue::LegacyTrigger,
                RbacIssue::WrongActions,
                RbacIssue::WrongActions,
                RbacIssue::Untrusted,
                RbacIssue::WrongActions,
            ],
            array_map(static fn(RbacFinding $finding): RbacIssue => $finding->issue, $plan->findings),
            'AFTER triggers of the application are not findings.',
        );
        self::assertSame(
            'ON DELETE NO ACTION ON UPDATE NO ACTION, not trusted',
            ListItem::at($plan->findings, 6)->observed,
            'Observed state of the child key.',
        );
        self::assertSame(
            'ON DELETE NO ACTION ON UPDATE NO ACTION, trusted',
            ListItem::at($plan->findings, 6)->required,
            'Required state of the child key.',
        );
        self::assertEquals(
            [
                new Statement('DROP TRIGGER [rbac].[trigger_auth_item_child]'),
                new Statement('DROP TRIGGER [rbac].[TRIGGER_DELETE_APP_AUTH_ITEM_CHILD]'),
                new Statement('DROP TRIGGER [rbac].[trigger_update_app_auth_item_child]'),
                new Statement('DROP TRIGGER [rbac].[trigger_app_auth_item_child]'),
                new Statement('ALTER TABLE [rbac].[app_auth_item_child] WITH CHECK CHECK CONSTRAINT [FK_child]'),
                new Statement('ALTER TABLE [rbac].[app_auth_item] DROP CONSTRAINT [FK_rule]'),
                new Statement(
                    'ALTER TABLE [rbac].[app_auth_item] ADD CONSTRAINT [FK_rule] FOREIGN KEY ([rule_name]) '
                    . 'REFERENCES [rbac].[app_auth_rule] ([name]) ON DELETE SET NULL ON UPDATE CASCADE',
                ),
                new Statement('ALTER TABLE [rbac].[app_auth_item_child] DROP CONSTRAINT [FK_parent]'),
                new Statement(
                    'ALTER TABLE [rbac].[app_auth_item_child] ADD CONSTRAINT [FK_parent] FOREIGN KEY ([parent]) '
                    . 'REFERENCES [rbac].[app_auth_item] ([name]) ON DELETE CASCADE ON UPDATE CASCADE',
                ),
                new Statement('ALTER TABLE [rbac].[app_auth_assignment] DROP CONSTRAINT [FK_item]'),
                new Statement(
                    'ALTER TABLE [rbac].[app_auth_assignment] ADD CONSTRAINT [FK_item] FOREIGN KEY ([item_name]) '
                    . 'REFERENCES [rbac].[app_auth_item] ([name]) ON DELETE CASCADE ON UPDATE CASCADE',
                ),
            ],
            $plan->statements(),
            'Triggers first, then the key without actions, then the others.',
        );
    }

    public function testLegacyTriggersFollowTheCatalogNameOfTheItemChildTable(): void
    {
        $tables = self::tables('rbac', '');
        $tables['itemChild'] = new TableName('rbac', 'App_Item_Child');

        $plan = RbacPlan::for(
            new RbacTableNames('rbac.auth_item', 'rbac.app_item_child', 'rbac.auth_assignment', 'rbac.auth_rule'),
            $tables,
            [],
            [
                new Trigger('rbac', 'trigger_app_item_child', true),
                new Trigger('rbac', 'TRIGGER_DELETE_APP_ITEM_CHILD', true),
                new Trigger('rbac', 'trigger_update_app_item_child', true),
            ],
        );

        self::assertSame(
            [RbacIssue::LegacyTrigger, RbacIssue::LegacyTrigger, RbacIssue::LegacyTrigger],
            [ListItem::at($plan->findings, 0)->issue, ListItem::at($plan->findings, 1)->issue, ListItem::at($plan->findings, 2)->issue],
            'Names built from the catalog name, compared case-insensitively.',
        );
    }

    public function testMigratedSchemaNeedsNothing(): void
    {
        $plan = RbacPlan::for(self::names(''), self::tables('dbo', ''), self::migratedForeignKeys(), []);

        self::assertSame(
            [RbacIssue::Ok, RbacIssue::Ok, RbacIssue::Ok, RbacIssue::Ok],
            array_map(static fn(RbacFinding $finding): RbacIssue => $finding->issue, $plan->findings),
            'Every key matches.',
        );
        self::assertSame('[dbo].[auth_item].[rule_name]', ListItem::at($plan->findings, 0)->subject, 'Subject is the quoted column.');
        self::assertSame([], $plan->statements(), 'Nothing to execute.');
    }

    public function testMissingForeignKeyIsAddedWithoutName(): void
    {
        $foreignKeys = self::migratedForeignKeys();
        unset($foreignKeys[2]);

        $plan = RbacPlan::for(self::names(''), self::tables('dbo', ''), array_values($foreignKeys), []);

        self::assertSame(RbacIssue::MissingForeignKey, ListItem::at($plan->findings, 2)->issue, 'The child key is missing.');
        self::assertSame('no foreign key', ListItem::at($plan->findings, 2)->observed, 'Observed text.');
        self::assertEquals(
            [
                new Statement(
                    'ALTER TABLE [dbo].[auth_item_child] ADD FOREIGN KEY ([child]) REFERENCES [dbo].[auth_item] ([name])',
                ),
            ],
            $plan->statements(),
            'No action clause, no constraint name.',
        );
    }

    public function testMissingItemChildTableNamesTriggersFromTheRawName(): void
    {
        $tables = self::tables('dbo', '');
        unset($tables['itemChild']);

        $plan = RbacPlan::for(self::names('x_'), $tables, [], [new Trigger('dbo', 'trigger_delete_x_auth_item_child', true)]);

        self::assertSame(RbacIssue::LegacyTrigger, ListItem::at($plan->findings, 1)->issue, 'Legacy name built from the raw name.');
    }

    public function testMissingTablesAreReportedAndTheirKeysSkipped(): void
    {
        $tables = self::tables('dbo', '');
        unset($tables['rule'], $tables['assignment']);

        $plan = RbacPlan::for(self::names(''), $tables, [], []);

        self::assertEquals(
            [
                new RbacFinding(RbacIssue::MissingTable, 'auth_assignment', 'table not found', ''),
                new RbacFinding(RbacIssue::MissingTable, 'auth_rule', 'table not found', ''),
            ],
            [ListItem::at($plan->findings, 0), ListItem::at($plan->findings, 1)],
            'Missing tables come first, by raw name.',
        );
        self::assertCount(4, $plan->findings, 'Only the two keys between existing tables are checked.');
        self::assertSame('[dbo].[auth_item_child].[parent]', ListItem::at($plan->findings, 2)->subject, 'Parent key checked.');
        self::assertSame('[dbo].[auth_item_child].[child]', ListItem::at($plan->findings, 3)->subject, 'Child key checked.');
    }

    public function testUnknownInsteadOfTriggerIsReportedAndKept(): void
    {
        $plan = RbacPlan::for(
            self::names(''),
            self::tables('dbo', ''),
            self::migratedForeignKeys(),
            [new Trigger('dbo', 'custom_guard', true)],
        );

        self::assertEquals(
            new RbacFinding(RbacIssue::UnknownTrigger, '[dbo].[custom_guard]', 'INSTEAD OF trigger', ''),
            ListItem::at($plan->findings, 0),
            'Unknown trigger finding.',
        );
        self::assertSame([], $plan->statements(), 'The trigger is not dropped.');
    }

    public function testWrongActionsOnTheChildKeyAreRemoved(): void
    {
        $foreignKeys = self::migratedForeignKeys();
        $foreignKeys[2] = self::foreignKey('dbo', 'FK_child', 'auth_item_child', 'child', 'auth_item', 'NO_ACTION', 'CASCADE');
        $foreignKeys[] = self::foreignKey('dbo', 'FK_other', 'auth_item_child', 'child', 'auth_rule', 'CASCADE', 'CASCADE');

        $plan = RbacPlan::for(self::names(''), self::tables('dbo', ''), array_values($foreignKeys), []);

        self::assertEquals(
            [
                new Statement('ALTER TABLE [dbo].[auth_item_child] DROP CONSTRAINT [FK_child]'),
                new Statement(
                    'ALTER TABLE [dbo].[auth_item_child] ADD CONSTRAINT [FK_child] FOREIGN KEY ([child]) '
                    . 'REFERENCES [dbo].[auth_item] ([name])',
                ),
            ],
            $plan->statements(),
            'Only the update action differs; keys to other tables are not ours.',
        );
    }

    private static function foreignKey(
        string $schema,
        string $name,
        string $table,
        string $column,
        string $referencedTable,
        string $onDelete,
        string $onUpdate,
        bool $trusted = true,
        bool $enabled = true,
    ): ForeignKey {
        return new ForeignKey(
            $name,
            new TableName($schema, $table),
            $column,
            new TableName($schema, $referencedTable),
            'name',
            $onDelete,
            $onUpdate,
            $trusted,
            $enabled,
        );
    }

    /**
     * @return list<ForeignKey>
     */
    private static function migratedForeignKeys(): array
    {
        return [
            self::foreignKey('dbo', 'FK_rule', 'auth_item', 'rule_name', 'auth_rule', 'SET_NULL', 'CASCADE'),
            self::foreignKey('dbo', 'FK_parent', 'auth_item_child', 'parent', 'auth_item', 'CASCADE', 'CASCADE'),
            self::foreignKey('dbo', 'FK_child', 'auth_item_child', 'child', 'auth_item', 'NO_ACTION', 'NO_ACTION'),
            self::foreignKey('dbo', 'FK_item', 'auth_assignment', 'item_name', 'auth_item', 'CASCADE', 'CASCADE'),
        ];
    }

    private static function names(string $prefix): RbacTableNames
    {
        return new RbacTableNames(
            "{$prefix}auth_item",
            "{$prefix}auth_item_child",
            "{$prefix}auth_assignment",
            "{$prefix}auth_rule",
        );
    }

    /**
     * @return array<'assignment'|'item'|'itemChild'|'rule', TableName>
     */
    private static function tables(string $schema, string $prefix): array
    {
        return [
            'item' => new TableName($schema, "{$prefix}auth_item"),
            'itemChild' => new TableName($schema, "{$prefix}auth_item_child"),
            'assignment' => new TableName($schema, "{$prefix}auth_assignment"),
            'rule' => new TableName($schema, "{$prefix}auth_rule"),
        ];
    }
}
