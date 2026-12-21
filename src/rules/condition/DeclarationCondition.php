<?php

declare(strict_types=1);

namespace yii\leap\rules\condition;

use PhpParser\Node\Stmt\ClassMethod;
use PHPStan\Reflection\ClassReflection;

/**
 * Restricts a method declaration detection to declarations whose signature or body is affected by the change.
 */
interface DeclarationCondition
{
    /**
     * Returns whether `$method`, declared by the class `$class`, satisfies the condition.
     */
    public function matches(ClassMethod $method, ClassReflection $class): bool;
}
