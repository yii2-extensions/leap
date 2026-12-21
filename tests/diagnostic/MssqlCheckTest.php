<?php

declare(strict_types=1);

namespace yii\leap\tests\diagnostic;

use PHPUnit\Framework\TestCase;
use yii\leap\diagnostic\MssqlCheck;
use yii\leap\diagnostic\Result;
use yii\leap\diagnostic\Status;
use yii\leap\mssql\Column;
use yii\leap\mssql\ForeignKey;
use yii\leap\mssql\RbacPlan;
use yii\leap\mssql\RbacTableNames;
use yii\leap\mssql\SessionPlan;
use yii\leap\mssql\TableName;
use yii\leap\mssql\Trigger;

/**
 * Unit tests for {@see MssqlCheck}, which reports the plans of the SQL Server migrations.
 */
final class MssqlCheckTest extends TestCase
{
    private const string MIGRATE = 'php yii migrate/up --migrationPath=@vendor/yii2-extensions/leap/migrations';

    public function testRbacFindings(): void
    {
        $item = new TableName('dbo', 'auth_item');
        $plan = RbacPlan::for(
            new RbacTableNames('auth_item', 'auth_item_child', 'auth_assignment', 'auth_rule'),
            ['item' => $item, 'itemChild' => new TableName('dbo', 'auth_item_child'), 'assignment' => new TableName('dbo', 'auth_assignment')],
            [
                new ForeignKey('FK_parent', new TableName('dbo', 'auth_item_child'), 'parent', $item, 'name', 'CASCADE', 'CASCADE', true, true),
            ],
            [new Trigger('dbo', 'trigger_auth_item_child', true), new Trigger('dbo', 'guard', true)],
        );

        self::assertEquals(
            [
                new Result('mssql-rbac', 'auth_rule', Status::Warning, 'table not found', 'the RBAC table', 'check the DbManager table configuration; the Yii RBAC migrations create the table.'),
                new Result(
                    'mssql-rbac',
                    '[dbo].[trigger_auth_item_child]',
                    Status::Fail,
                    'present',
                    'absent',
                    'after a backup, in the maintenance window of the switch, run the migration '
                    . 'm261127_000002_leap_mssql_rbac_cascades (' . self::MIGRATE . ').',
                ),
                new Result(
                    'mssql-rbac',
                    '[dbo].[guard]',
                    Status::Warning,
                    'INSTEAD OF trigger',
                    'no INSTEAD OF trigger',
                    'review the trigger: it intercepts the deletes and renames that DbManager runs on Yii 22.0; the leap '
                    . 'migration keeps it.',
                ),
                new Result(
                    'mssql-rbac',
                    '[dbo].[auth_item_child].[parent]',
                    Status::Pass,
                    'ON DELETE CASCADE ON UPDATE CASCADE, trusted',
                    'ON DELETE CASCADE ON UPDATE CASCADE, trusted',
                    'none.',
                ),
                new Result(
                    'mssql-rbac',
                    '[dbo].[auth_item_child].[child]',
                    Status::Fail,
                    'no foreign key',
                    'ON DELETE NO ACTION ON UPDATE NO ACTION, trusted',
                    'after a backup, in the maintenance window of the switch, run the migration '
                    . 'm261127_000002_leap_mssql_rbac_cascades (' . self::MIGRATE . ').',
                ),
                new Result(
                    'mssql-rbac',
                    '[dbo].[auth_assignment].[item_name]',
                    Status::Fail,
                    'no foreign key',
                    'ON DELETE CASCADE ON UPDATE CASCADE, trusted',
                    'after a backup, in the maintenance window of the switch, run the migration '
                    . 'm261127_000002_leap_mssql_rbac_cascades (' . self::MIGRATE . ').',
                ),
            ],
            MssqlCheck::rbac($plan),
            'One result per finding.',
        );
    }

    public function testSessionStates(): void
    {
        $table = new TableName('dbo', 'session');

        self::assertEquals(
            new Result('mssql-session', '[dbo].[session].[data]', Status::Pass, 'varbinary(max) NULL', 'varbinary(max) NULL', 'none.'),
            MssqlCheck::session(SessionPlan::for('session', $table, [new Column('data', 'varbinary', -1, true)])),
            'Binary column.',
        );
        self::assertEquals(
            new Result(
                'mssql-session',
                '[dbo].[session].[data]',
                Status::Fail,
                'nvarchar(max) NULL',
                'varbinary(max) NULL',
                'after a backup, in the maintenance window of the switch, run the migration '
                . 'm261127_000001_leap_mssql_session_data (' . self::MIGRATE . ').',
            ),
            MssqlCheck::session(SessionPlan::for('session', $table, [new Column('data', 'nvarchar', -1, true)])),
            'Character column.',
        );
        self::assertEquals(
            new Result(
                'mssql-session',
                'app_session',
                Status::Warning,
                'table not found',
                'varbinary(max) NULL',
                'check the sessionTable configuration; Yii 22.0 creates new session tables with the required column.',
            ),
            MssqlCheck::session(SessionPlan::for('app_session', null, [])),
            'Missing table.',
        );
        self::assertEquals(
            new Result(
                'mssql-session',
                '[dbo].[session].[data]',
                Status::Fail,
                'xml NULL',
                'varbinary(max) NULL',
                'convert the column by hand; the leap migration converts only character and binary columns.',
            ),
            MssqlCheck::session(SessionPlan::for('session', $table, [new Column('data', 'xml', -1, true)])),
            'Unsupported column.',
        );
        self::assertSame(
            'convert the column by hand; the leap migration converts only character and binary columns.',
            MssqlCheck::session(SessionPlan::for('session', $table, []))->action,
            'Missing column.',
        );
    }
}
