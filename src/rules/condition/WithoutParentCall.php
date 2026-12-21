<?php

declare(strict_types=1);

namespace yii\leap\rules\condition;

use PhpParser\Node;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use PHPStan\Reflection\ClassReflection;

use function strtolower;

/**
 * Matches method declarations with a body that contains no `parent::` call of the same method, such as
 * `parent::init()` in `init()`.
 */
final readonly class WithoutParentCall implements DeclarationCondition
{
    /**
     * @param bool $anyClass Whether a static call of the method on any class counts as the call, as for the Rector
     * rule that adds `parent::init()`, which leaves such methods unchanged.
     */
    public function __construct(private bool $anyClass = false) {}

    public function matches(ClassMethod $method, ClassReflection $class): bool
    {
        $name = $method->name->toLowerString();
        $anyClass = $this->anyClass;

        return $method->stmts !== null
            && (new NodeFinder())->findFirst(
                $method->stmts,
                static fn(Node $node): bool => $node instanceof StaticCall
                    && $node->name instanceof Identifier
                    && strtolower($node->name->name) === $name
                    && ($anyClass || ($node->class instanceof Name && $node->class->toLowerString() === 'parent')),
            ) === null;
    }
}
