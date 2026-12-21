<?php

declare(strict_types=1);

namespace yii\leap\rules\condition;

use PhpParser\Node\Stmt\ClassMethod;
use PHPStan\Reflection\ClassReflection;
use yii\leap\reflection\Ancestor;

/**
 * Matches method declarations whose class has a parent that inherits the method from the given framework class or
 * one of its parents, as {@see Ancestor::parentInheritsMethod()} checks.
 */
final readonly class ParentInheritsMethod implements DeclarationCondition
{
    /**
     * @param string $class Framework class that declares or inherits the method.
     */
    public function __construct(private string $class) {}

    public function matches(ClassMethod $method, ClassReflection $class): bool
    {
        return Ancestor::parentInheritsMethod($class, $method->name->toString(), $this->class);
    }
}
