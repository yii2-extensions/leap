<?php

declare(strict_types=1);

namespace yii\leap\rules\condition;

use PhpParser\Node\Expr\Throw_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Return_;
use PHPStan\Reflection\ClassReflection;

use function array_shift;

/**
 * Matches method declarations whose body consists of a single `throw` statement, or of `return throw ...;`.
 */
final class OnlyThrows implements DeclarationCondition
{
    public function matches(ClassMethod $method, ClassReflection $class): bool
    {
        $statements = $method->stmts ?? [];
        $first = array_shift($statements);

        return $statements === []
            && ($first instanceof Expression || $first instanceof Return_)
            && $first->expr instanceof Throw_;
    }
}
