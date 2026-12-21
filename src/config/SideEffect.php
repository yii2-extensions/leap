<?php

declare(strict_types=1);

namespace yii\leap\config;

use PhpParser\Node;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\BinaryOp\BooleanAnd;
use PhpParser\Node\Expr\BinaryOp\BooleanOr;
use PhpParser\Node\Expr\BinaryOp\Coalesce;
use PhpParser\Node\Expr\BinaryOp\Identical;
use PhpParser\Node\Expr\BinaryOp\NotIdentical;
use PhpParser\Node\Expr\BooleanNot;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\Float_;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Scalar\String_;
use PhpParser\NodeFinder;

/**
 * Tells whether removing an expression from the code can change what the code does besides the removed value.
 */
final class SideEffect
{
    /**
     * Node classes that only read a value already there: literals, constants, variables, and the arrays and
     * conditions built from them.
     */
    private const array INERT = [
        Array_::class,
        ArrayItem::class,
        BooleanAnd::class,
        BooleanNot::class,
        BooleanOr::class,
        ClassConstFetch::class,
        Coalesce::class,
        ConstFetch::class,
        Float_::class,
        Identical::class,
        Identifier::class,
        Int_::class,
        Name::class,
        NotIdentical::class,
        String_::class,
        Ternary::class,
        Variable::class,
    ];

    /**
     * Returns whether `$expr`, or an expression nested in it, is anything but a literal, a constant, a constant of a
     * named class, a variable, or an array, a strict comparison or a condition of those.
     *
     * Every other expression counts, because evaluating it may run code: calls and assignments, and also property
     * reads and array offsets (`__get()`, `offsetGet()`), string casts, concatenations and interpolations
     * (`__toString()`), and the body of a closure.
     */
    public static function in(Expr $expr): bool
    {
        return (new NodeFinder())->findFirst(
            $expr,
            static function (Node $node): bool {
                foreach (self::INERT as $class) {
                    if ($node instanceof $class) {
                        return false;
                    }
                }

                return true;
            },
        ) !== null;
    }
}
