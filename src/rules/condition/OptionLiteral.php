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
 * Matches configurations that write the value of the detected option as a string literal, a constant such as `false`
 * or a constant of a named class such as `Foo::class`, the forms that the rewrite of an obsolete option accepts.
 */
final class OptionLiteral implements OptionCondition
{
    public function matches(Array_|null $config, ArrayItem|null $option, string $class, Scope $scope): bool
    {
        $value = $option?->value;

        return $value instanceof String_
            || $value instanceof ConstFetch
            || ($value instanceof ClassConstFetch && $value->class instanceof Name);
    }
}
