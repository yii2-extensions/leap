<?php

declare(strict_types=1);

namespace yii\leap\tests\rules;

use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Return_;
use PhpParser\NodeTraverser;
use PhpParser\ParserFactory;
use PHPUnit\Framework\TestCase;
use yii\leap\rules\ParentLinks;

/**
 * Unit tests for {@see ParentLinks}.
 */
final class ParentLinksTest extends TestCase
{
    public function testLinkEveryNodeToItsParent(): void
    {
        $statements = (new ParserFactory())->createForHostVersion()->parse("<?php\nreturn ['a' => ['b']];\nfoo();\n");

        self::assertNotNull($statements, 'Code must parse.');

        (new NodeTraverser(new ParentLinks()))->traverse($statements);

        $return = $statements[0] ?? null;
        $call = $statements[1] ?? null;

        self::assertNotNull($call, 'Second statement must parse.');
        self::assertInstanceOf(Return_::class, $return, 'First statement must be the return.');
        self::assertInstanceOf(Array_::class, $return->expr, 'Return must hold the array.');

        $outer = $return->expr;
        $item = $outer->items[0] ?? null;

        self::assertNotNull($item, 'Array must have an item.');
        self::assertInstanceOf(Array_::class, $item->value, 'Item must hold the inner array.');

        $inner = $item->value->items[0] ?? null;

        self::assertNotNull($inner, 'Inner array must have an item.');
        self::assertNull(ParentLinks::of($return), "Top-level statement must have 'null' as parent.");
        self::assertNull(ParentLinks::of($call), "Every top-level statement must have 'null' as parent.");
        self::assertSame($return, ParentLinks::of($outer), 'Array parent must be the return.');
        self::assertSame($outer, ParentLinks::of($item), 'Item parent must be the array.');
        self::assertSame($item, ParentLinks::of($item->value), 'Inner array parent must be the item.');
        self::assertSame($item->value, ParentLinks::of($inner), 'Inner item parent must be the inner array.');
        self::assertSame($item, ParentLinks::of($item->key ?? new String_('')), 'Key parent must be the item.');
    }

    public function testReturnNullForANodeThatNoParserLinked(): void
    {
        self::assertNull(ParentLinks::of(new String_('a')), "Unlinked node must have 'null' as parent.");
    }
}
