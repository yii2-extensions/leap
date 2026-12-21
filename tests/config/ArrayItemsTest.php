<?php

declare(strict_types=1);

namespace yii\leap\tests\config;

use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Expression;
use PhpParser\ParserFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use yii\leap\config\ArrayItems;

/**
 * Unit tests for the key lookups of {@see ArrayItems} on parsed array literals.
 */
final class ArrayItemsTest extends TestCase
{
    /**
     * @return array<string, array{string, string|null}>
     */
    public static function provideClassItems(): array
    {
        return [
            'class only' => ["['class' => 1, 'option' => 3]", 'class'],
            'dunder class only' => ["['__class' => 2, 'option' => 3]", '__class'],
            'neither' => ["['option' => 3]", null],
            'both' => ["['class' => 1, '__class' => 2]", null],
            'repeated class' => ["['class' => 1, 'class' => 1]", null],
            'repeated dunder class beside class' => ["['class' => 1, '__class' => 2, '__class' => 2]", null],
            'repeated class beside dunder class' => ["['class' => 1, 'class' => 1, '__class' => 2]", null],
            'unpacked array beside class' => ["['class' => 1, ...\$override]", null],
            'dynamic key beside dunder class' => ["['__class' => 2, \$key => 1]", null],
        ];
    }
    /**
     * @return array<string, array{string, int|null}>
     */
    public static function provideEntryCounts(): array
    {
        return [
            'empty' => ['[]', 0],
            'positional items' => ["['a', 'b']", 2],
            'distinct string keys' => ["['a' => 'x', 'b' => 'y', 'c']", 3],
            'repeated string key' => ["['a' => 'x', 'b' => 'y', 'a' => 'z']", null],
            'numeric string key' => ["['a', '0' => 'b']", null],
            'integer key' => ["['a', 0 => 'b']", null],
            'dynamic key' => ["['a', \$key => 'b']", null],
            'unpacked item' => ["['a', ...\$more]", null],
        ];
    }

    /**
     * @return array<string, array{string, string|null, bool}>
     */
    public static function provideLookups(): array
    {
        return [
            'single item' => ["['class' => 'A', 'option' => 1]", '1', false],
            'key after positional items' => ["['a', 'b', 'option' => 1]", '1', false],
            'integer keys beside it' => ["[0 => 'a', 'option' => 1]", '1', false],
            'missing key' => ["['class' => 'A']", null, true],
            'empty array' => ['[]', null, true],
            'key of another case' => ["['Option' => 1]", null, true],
            'repeated key' => ["['option' => 1, 'option' => 2]", null, false],
            'unpacked array after it' => ["['option' => 1, ...\$override]", null, false],
            'unpacked array before it' => ["[...\$defaults, 'option' => 1]", null, false],
            'unpacked array without it' => ["['class' => 'A', ...\$override]", null, false],
            'dynamic key beside it' => ["['option' => 1, \$key => 2]", null, false],
            'dynamic key without it' => ["['class' => 'A', \$key => 2]", null, false],
            'constant key' => ['[self::OPTION => 2]', null, false],
        ];
    }

    #[DataProvider('provideClassItems')]
    public function testClassItemNeedsTheOtherKeyToBeAbsent(string $code, string|null $key): void
    {
        $item = ArrayItems::classItem(self::parse($code));

        self::assertSame($key === null, $item === null, 'Whether one item provably names the class.');

        if ($item !== null) {
            self::assertInstanceOf(String_::class, $item->key, 'Class items have string keys.');
            self::assertSame($key, $item->key->value, 'Key of the class item.');
        }
    }

    #[DataProvider('provideEntryCounts')]
    public function testEntryCountIsKnownOnlyWithoutKeyCollisions(string $code, int|null $expected): void
    {
        self::assertSame($expected, ArrayItems::entryCount(self::parse($code)), 'Number of entries.');
    }

    #[DataProvider('provideLookups')]
    public function testItemIsReturnedOnlyWhenItsValueIsEffective(string $code, string|null $value, bool $lacks): void
    {
        $array = self::parse($code);
        $item = ArrayItems::item($array, 'option');

        self::assertSame($value !== null, $item !== null, 'Whether one item provably holds the key.');
        self::assertSame($lacks, ArrayItems::lacks($array, 'option'), 'Whether the key is provably missing.');

        if ($item !== null) {
            self::assertInstanceOf(Int_::class, $item->value, 'Fixture values are integers.');
            self::assertSame((int) $value, $item->value->value, 'Value of the item.');
        }
    }

    private static function parse(string $code): Array_
    {
        $stmts = (new ParserFactory())->createForHostVersion()->parse("<?php $code;");
        $expression = $stmts[0] ?? null;

        self::assertInstanceOf(Expression::class, $expression, 'Code must be an expression statement.');
        self::assertInstanceOf(Array_::class, $expression->expr, 'Code must be an array literal.');

        return $expression->expr;
    }
}
