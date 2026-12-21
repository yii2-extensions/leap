<?php

declare(strict_types=1);

namespace yii\leap\tests\mssql;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use yii\leap\mssql\Column;

/**
 * Unit tests for {@see Column} declarations.
 */
final class ColumnTest extends TestCase
{
    /**
     * @return array<string, array{string, int, bool, string}>
     */
    public static function provideDefinitions(): array
    {
        return [
            'unicode max' => ['nvarchar', -1, true, 'nvarchar(max) NULL'],
            'unicode sized' => ['NCHAR', 20, false, 'nchar(10) NOT NULL'],
            'binary max' => ['varbinary', -1, true, 'varbinary(max) NULL'],
            'binary sized' => ['binary', 16, true, 'binary(16) NULL'],
            'character sized' => ['varchar', 64, true, 'varchar(64) NULL'],
            'character max' => ['char', -1, true, 'char(max) NULL'],
            'unicode varying max' => ['nchar', -1, true, 'nchar(max) NULL'],
            'legacy text' => ['ntext', 16, true, 'ntext NULL'],
            'integer' => ['int', 4, false, 'int NOT NULL'],
        ];
    }

    #[DataProvider('provideDefinitions')]
    public function testDefinitionRendersTypeLengthAndNullability(
        string $type,
        int $maxLength,
        bool $nullable,
        string $expected,
    ): void {
        self::assertSame($expected, (new Column('data', $type, $maxLength, $nullable))->definition(), 'Declaration.');
    }
}
