<?php

declare(strict_types=1);

namespace yii\leap\rules\condition;

use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PHPStan\Analyser\Scope;

/**
 * Matches configurations that set the detected option to a constant value, which a rewrite can remove without
 * dropping a side effect.
 */
final class OptionConstant implements OptionCondition
{
    public function matches(Array_|null $config, ArrayItem|null $option, string $class, Scope $scope): bool
    {
        return $option !== null && $scope->getType($option->value)->isConstantValue()->yes();
    }
}
