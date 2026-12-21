<?php

declare(strict_types=1);

namespace yii\leap\tests\mssql;

use PHPUnit\Framework\TestCase;
use yii\leap\db\Statement;
use yii\leap\mssql\Column;
use yii\leap\mssql\SessionPlan;
use yii\leap\mssql\SessionState;
use yii\leap\mssql\TableName;
use yii\leap\tests\support\ListItem;

/**
 * Unit tests for the decisions and statements of {@see SessionPlan}.
 */
final class SessionPlanTest extends TestCase
{
    public function testBinaryColumnOfAnotherLengthIsAlteredInPlace(): void
    {
        $plan = SessionPlan::for('session', new TableName('dbo', 'session'), [new Column('data', 'varbinary', 100, false)]);

        self::assertSame(SessionState::ConvertBinary, $plan->state, 'Binary types convert in place.');
        self::assertSame('varbinary(100) NOT NULL', $plan->observed, 'Observed declaration.');
        self::assertEquals(
            [new Statement('ALTER TABLE [dbo].[session] ALTER COLUMN [data] VARBINARY(MAX) NULL')],
            $plan->statements,
            'One ALTER COLUMN statement.',
        );
    }

    public function testExactColumnNameWinsOverCaseVariants(): void
    {
        $text = new Column('data', 'nvarchar', -1, true);
        $binary = new Column('DATA', 'varbinary', -1, true);

        foreach ([[$text, $binary], [$binary, $text]] as $columns) {
            $plan = SessionPlan::for('session', new TableName('dbo', 'session'), $columns);

            self::assertSame(SessionState::ConvertText, $plan->state, 'The column named data is the payload column.');
        }

        $variants = SessionPlan::for(
            'session',
            new TableName('dbo', 'session'),
            [new Column('Data', 'nvarchar', -1, true), new Column('DATA', 'varbinary', -1, true)],
        );

        self::assertSame(SessionState::Binary, $variants->state, 'Without an exact name, the last variant counts.');
    }

    public function testImageColumnIsAlteredInPlace(): void
    {
        $plan = SessionPlan::for('session', new TableName('dbo', 'session'), [new Column('data', 'IMAGE', 16, true)]);

        self::assertSame(SessionState::ConvertBinary, $plan->state, 'SQL Server converts image in place.');
    }

    public function testMissingColumnIsReported(): void
    {
        $plan = SessionPlan::for('session', new TableName('dbo', 'session'), [new Column('id', 'nvarchar', 510, false)]);

        self::assertSame(SessionState::MissingColumn, $plan->state, 'No data column.');
        self::assertSame("no column 'data'", $plan->observed, 'Observed text.');
        self::assertSame([], $plan->statements, 'Nothing to execute.');
    }

    public function testMissingTableKeepsTheRawName(): void
    {
        $plan = SessionPlan::for('app_session', null, []);

        self::assertSame(SessionState::MissingTable, $plan->state, 'No table.');
        self::assertSame('app_session', $plan->subject, 'Subject is the raw name.');
        self::assertSame('table not found', $plan->observed, 'Observed text.');
        self::assertSame([], $plan->statements, 'Nothing to execute.');
    }

    public function testRequiredColumnNeedsNothing(): void
    {
        $plan = SessionPlan::for('session', new TableName('dbo', 'session'), [new Column('DATA', 'VARBINARY', -1, true)]);

        self::assertSame(SessionState::Binary, $plan->state, 'Already varbinary(max) NULL.');
        self::assertSame('[dbo].[session]', $plan->subject, 'Subject is the quoted table.');
        self::assertSame([], $plan->statements, 'Nothing to execute.');
    }

    public function testTemporaryNameComparesCaseInsensitively(): void
    {
        $plan = SessionPlan::for(
            'session',
            new TableName('dbo', 'session'),
            [new Column('DATA', 'ntext', 16, true), new Column('data_binary', 'int', 4, true)],
        );

        self::assertEquals(
            new Statement('ALTER TABLE [dbo].[session] ADD [DATA_binary_1] VARBINARY(MAX) NULL'),
            ListItem::at($plan->statements, 0),
            'An existing column in another case is avoided.',
        );
    }

    public function testTextColumnIsCopiedIntoAFreeBinaryColumn(): void
    {
        $plan = SessionPlan::for(
            'session',
            new TableName('app', 'session'),
            [
                new Column('id', 'nvarchar', 510, false),
                new Column('data_binary', 'int', 4, true),
                new Column('DATA_BINARY_1', 'int', 4, true),
                new Column('data', 'nvarchar', -1, true),
            ],
        );

        self::assertSame(SessionState::ConvertText, $plan->state, 'Character data is copied.');
        self::assertSame('nvarchar(max) NULL', $plan->observed, 'Observed declaration.');
        self::assertEquals(
            [
                new Statement('ALTER TABLE [app].[session] ADD [data_binary_2] VARBINARY(MAX) NULL'),
                new Statement(
                    'UPDATE [app].[session] SET [data_binary_2] = CONVERT(VARBINARY(MAX), CONVERT(VARCHAR(MAX), '
                    . 'CONVERT(NVARCHAR(MAX), [data]) COLLATE Latin1_General_100_CI_AS_SC_UTF8)) WHERE [data] IS NOT NULL',
                ),
                new Statement('ALTER TABLE [app].[session] DROP COLUMN [data]'),
                new Statement(
                    "EXEC sp_rename @objname = :object, @newname = :name, @objtype = 'COLUMN'",
                    [':object' => '[app].[session].[data_binary_2]', ':name' => 'data'],
                ),
            ],
            $plan->statements,
            'Add, copy the UTF-8 bytes, drop, rename.',
        );
    }

    public function testTextColumnIsCopiedIntoTheBinaryColumn(): void
    {
        $plan = SessionPlan::for('session', new TableName('dbo', 'session'), [new Column('data', 'nvarchar', -1, true)]);

        self::assertEquals(
            new Statement('ALTER TABLE [dbo].[session] ADD [data_binary] VARBINARY(MAX) NULL'),
            ListItem::at($plan->statements, 0),
            'The data column name with a suffix.',
        );
    }

    public function testUnsupportedTypeIsReported(): void
    {
        $plan = SessionPlan::for('session', new TableName('dbo', 'session'), [new Column('data', 'xml', -1, true)]);

        self::assertSame(SessionState::Unsupported, $plan->state, 'Neither character nor binary data.');
        self::assertSame([], $plan->statements, 'Nothing to execute.');
    }
}
