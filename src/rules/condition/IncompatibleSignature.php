<?php

declare(strict_types=1);

namespace yii\leap\rules\condition;

use PhpParser\Node\Stmt\ClassMethod;
use PHPStan\Reflection\ClassReflection;

use function count;

/**
 * Matches method declarations that a parent method with a native return type and a minimum number of parameters
 * makes incompatible: the declaration lacks a return type, or has fewer parameters and no variadic one to receive
 * the rest.
 */
final readonly class IncompatibleSignature implements DeclarationCondition
{
    /**
     * @param int $parameters Number of parameters of the parent method.
     */
    public function __construct(private int $parameters) {}

    public function matches(ClassMethod $method, ClassReflection $class): bool
    {
        $lastParameter = $method->params[count($method->params) - 1] ?? null;

        return $method->returnType === null
            || (count($method->params) < $this->parameters && $lastParameter?->variadic !== true);
    }
}
