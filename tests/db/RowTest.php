<?php

declare(strict_types=1);

namespace yii\leap\tests\db;

use PHPUnit\Framework\TestCase;
use yii\leap\db\Row;

/**
 * Unit tests for {@see Row}.
 */
final class RowTest extends TestCase
{
    public function testKeyedDropsIntegerKeys(): void
    {
        self::assertSame(['name' => 'a', 'type' => 1], Row::keyed([0 => 'a', 'name' => 'a', 1 => 1, 'type' => 1]), 'Only named columns.');
    }

    public function testReadersConvertDriverValues(): void
    {
        $row = ['one' => 1, 'text' => '1', 'zero' => '0', 'true' => true, 'null' => null, 'list' => [1], 'n' => '-1'];

        self::assertTrue(Row::flag($row, 'one'), "Integer '1' is a true flag.");
        self::assertTrue(Row::flag($row, 'text'), "String '1' is a true flag.");
        self::assertTrue(Row::flag($row, 'true'), "Boolean 'true' is a true flag.");
        self::assertFalse(Row::flag($row, 'zero'), "String '0' is a false flag.");
        self::assertFalse(Row::flag($row, 'missing'), 'A missing column is a false flag.');
        self::assertSame(-1, Row::int($row, 'n'), 'Numeric strings become integers.');
        self::assertSame('', Row::string($row, 'null'), "'null' becomes an empty string.");
        self::assertSame('', Row::string($row, 'list'), 'Arrays become an empty string.');
        self::assertSame('1', Row::string($row, 'one'), 'Integers become strings.');
    }
}
