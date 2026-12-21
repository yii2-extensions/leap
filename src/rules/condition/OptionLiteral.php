<?php

declare(strict_types=1);

namespace yii\leap\rules\condition;

use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;

/**
 * Matches configurations that write the value of the detected option in a form that the rewrite of an obsolete
 * option accepts: for a class name, a string literal or a constant of a named class such as `Foo::class`; for a
 * boolean, a constant such as `false`.
 */
final readonly class OptionLiteral implements OptionCondition
{
    /**
     * @param bool $className Whether the obsolete value is a class name; otherwise it is a boolean.
     */
    public function __construct(private bool $className) {}

    public function matches(Array_|null $config, ArrayItem|null $option, string $class, Scope $scope): bool
    {
        $value = $option?->value;

        if (!$this->className) {
            return $value instanceof ConstFetch;
        }

        return $value instanceof String_ || ($value instanceof ClassConstFetch && $value->class instanceof Name);
    }
}
