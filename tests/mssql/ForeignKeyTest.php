<?php

declare(strict_types=1);

namespace yii\leap\tests\mssql;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use yii\leap\mssql\ForeignKey;
use yii\leap\mssql\TableName;

/**
 * Unit tests for {@see ForeignKey}.
 */
final class ForeignKeyTest extends TestCase
{
    /**
     * @return array<string, array{TableName, string, TableName, string, bool}>
     */
    public static function provideLinks(): array
    {
        $item = new TableName('dbo', 'auth_item');
        $rule = new TableName('dbo', 'auth_rule');

        return [
            'same link, other case' => [$item, 'RULE_NAME', $rule, 'NAME', true],
            'catalog names in another case' => [$item, 'rule_name', $rule, 'name', true],
            'other table' => [$rule, 'rule_name', $rule, 'name', false],
            'other column' => [$item, 'name', $rule, 'name', false],
            'other referenced table' => [$item, 'rule_name', $item, 'name', false],
            'other referenced column' => [$item, 'rule_name', $rule, 'data', false],
        ];
    }
    /**
     * @return array<string, array{bool, bool, string}>
     */
    public static function provideStates(): array
    {
        return [
            'trusted' => [true, true, 'ON DELETE SET NULL ON UPDATE CASCADE, trusted'],
            'not trusted' => [false, true, 'ON DELETE SET NULL ON UPDATE CASCADE, not trusted'],
            'disabled' => [false, false, 'ON DELETE SET NULL ON UPDATE CASCADE, disabled'],
            'disabled but trusted' => [true, false, 'ON DELETE SET NULL ON UPDATE CASCADE, disabled'],
        ];
    }

    #[DataProvider('provideStates')]
    public function testDescribeNamesActionsAndState(bool $trusted, bool $enabled, string $expected): void
    {
        self::assertSame($expected, self::foreignKey($trusted, $enabled)->describe(), 'Actions, then the state.');
    }

    #[DataProvider('provideLinks')]
    public function testLinksMatchesTablesAndColumns(
        TableName $table,
        string $column,
        TableName $referencedTable,
        string $referencedColumn,
        bool $expected,
    ): void {
        self::assertSame(
            $expected,
            self::foreignKey(true, true)->links($table, $column, $referencedTable, $referencedColumn),
            'Every part of the link must match.',
        );
        self::assertSame(
            $expected,
            self::foreignKey(true, true, 'Rule_Name', 'Name')->links($table, $column, $referencedTable, $referencedColumn),
            'Catalog column names compare case-insensitively too.',
        );
    }

    private static function foreignKey(
        bool $trusted,
        bool $enabled,
        string $column = 'rule_name',
        string $referencedColumn = 'name',
    ): ForeignKey {
        return new ForeignKey(
            'FK__auth_item__rule',
            new TableName('dbo', 'auth_item'),
            $column,
            new TableName('dbo', 'auth_rule'),
            $referencedColumn,
            'SET_NULL',
            'CASCADE',
            $trusted,
            $enabled,
        );
    }
}
