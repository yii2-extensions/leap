<?php

declare(strict_types=1);

namespace yii\leap\tests\mssql;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use yii\leap\mssql\Identifier;
use yii\leap\mssql\TableName;

/**
 * Unit tests for {@see Identifier} and the quoting of {@see TableName}.
 */
final class IdentifierTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function provideObjectNames(): array
    {
        return [
            'table' => ['session', '[session]'],
            'schema and table' => ['rbac.auth_item', '[rbac].[auth_item]'],
            'closing bracket' => ['a]b', '[a]]b]'],
            'already quoted' => ['[rbac].[auth_item]', '[rbac].[auth_item]'],
        ];
    }

    #[DataProvider('provideObjectNames')]
    public function testObjectNameQuotesEveryPart(string $rawName, string $expected): void
    {
        self::assertSame($expected, Identifier::objectName($rawName), 'Each part must be bracket-quoted once.');
    }

    public function testQuoteDoublesClosingBrackets(): void
    {
        self::assertSame('[x]]]]y]', Identifier::quote('x]]y'), 'Every closing bracket must be doubled.');
    }

    public function testTableNameComparesSchemaAndName(): void
    {
        $table = new TableName('dbo', 'session');

        self::assertSame('[dbo].[session]', $table->quoted(), 'Both parts must be quoted.');
        self::assertTrue($table->equals(new TableName('dbo', 'session')), 'Same parts must be equal.');
        self::assertFalse($table->equals(new TableName('app', 'session')), 'Another schema must differ.');
        self::assertFalse($table->equals(new TableName('dbo', 'sessions')), 'Another name must differ.');
    }
}
