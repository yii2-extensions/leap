<?php

declare(strict_types=1);

namespace yii\leap\rules\condition;

use PhpParser\Node;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use PHPStan\Reflection\ClassReflection;

use function strtolower;

/**
 * Matches method declarations with a body that contains no static call of a method with the same name, such as
 * `parent::init()` in `init()`.
 *
 * Any static call with the name counts, as for the Rector rule that adds the call, so both agree on the methods they
 * leave unchanged.
 */
final class WithoutParentCall implements DeclarationCondition
{
    public function matches(ClassMethod $method, ClassReflection $class): bool
    {
        $name = $method->name->toLowerString();

        return $method->stmts !== null
            && (new NodeFinder())->findFirst(
                $method->stmts,
                static fn(Node $node): bool => $node instanceof StaticCall
                    && $node->name instanceof Identifier
                    && strtolower($node->name->name) === $name,
            ) === null;
    }
}
