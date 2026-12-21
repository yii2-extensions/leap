<?php

declare(strict_types=1);

namespace yii\leap\rules\condition;

use PhpParser\Node\Stmt\ClassMethod;
use PHPStan\Reflection\ClassReflection;

/**
 * Matches method declarations that are not public.
 */
final class NotPublic implements DeclarationCondition
{
    public function matches(ClassMethod $method, ClassReflection $class): bool
    {
        return !$method->isPublic();
    }
}
