<?php

declare(strict_types=1);

namespace yii\leap\rules\condition;

use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Stmt\ClassMethod;
use PHPStan\Reflection\ClassReflection;

/**
 * Matches method declarations that have a parameter at a position under another name than the given one.
 */
final readonly class ParameterNotNamed implements DeclarationCondition
{
    /**
     * @param int $position Zero-based position of the parameter.
     * @param string $name Name, without `$`, under which the parameter would receive the new argument.
     */
    public function __construct(private int $position, private string $name) {}

    public function matches(ClassMethod $method, ClassReflection $class): bool
    {
        $parameter = $method->params[$this->position] ?? null;

        return $parameter !== null
            && $parameter->var instanceof Variable
            && $parameter->var->name !== $this->name;
    }
}
