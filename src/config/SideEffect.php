<?php

declare(strict_types=1);

namespace yii\leap\config;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\AssignOp;
use PhpParser\Node\Expr\AssignRef;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\Clone_;
use PhpParser\Node\Expr\Eval_;
use PhpParser\Node\Expr\Exit_;
use PhpParser\Node\Expr\Include_;
use PhpParser\Node\Expr\PostDec;
use PhpParser\Node\Expr\PostInc;
use PhpParser\Node\Expr\PreDec;
use PhpParser\Node\Expr\PreInc;
use PhpParser\Node\Expr\Print_;
use PhpParser\Node\Expr\ShellExec;
use PhpParser\Node\Expr\Throw_;
use PhpParser\Node\Expr\Yield_;
use PhpParser\Node\Expr\YieldFrom;
use PhpParser\NodeFinder;

/**
 * Tells whether removing an expression from the code can change what the code does besides the removed value.
 */
final class SideEffect
{
    /**
     * Node classes whose evaluation can change state, at any depth of an expression.
     */
    private const array NODES = [
        Assign::class,
        AssignOp::class,
        AssignRef::class,
        CallLike::class,
        Clone_::class,
        Eval_::class,
        Exit_::class,
        Include_::class,
        PostDec::class,
        PostInc::class,
        PreDec::class,
        PreInc::class,
        Print_::class,
        ShellExec::class,
        Throw_::class,
        Yield_::class,
        YieldFrom::class,
    ];

    /**
     * Returns whether `$expr`, or an expression nested in it, assigns, increments, calls, instantiates, clones,
     * includes, prints, yields, throws or exits.
     *
     * Every call counts, including calls of functions known to be pure, and so does the body of a closure that the
     * expression declares.
     */
    public static function in(Expr $expr): bool
    {
        return (new NodeFinder())->findFirst(
            $expr,
            static function (Node $node): bool {
                foreach (self::NODES as $class) {
                    if ($node instanceof $class) {
                        return true;
                    }
                }

                return false;
            },
        ) !== null;
    }
}
