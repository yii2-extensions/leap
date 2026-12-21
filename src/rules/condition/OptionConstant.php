<?php

declare(strict_types=1);

namespace yii\leap\rules\condition;

use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PHPStan\Analyser\Scope;
use yii\leap\config\SideEffect;

/**
 * Matches configurations that set the detected option to a constant value through an expression without side
 * effects, which a rewrite can remove.
 */
final class OptionConstant implements OptionCondition
{
    public function matches(Array_|null $config, ArrayItem|null $option, string $class, Scope $scope): bool
    {
        return $option !== null
            && !SideEffect::in($option->value)
            && $scope->getType($option->value)->isConstantValue()->yes();
    }
}
