<?php

declare(strict_types=1);

namespace yii\leap\rules\condition;

use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PHPStan\Analyser\Scope;

/**
 * Matches configurations that lack the detected option; without this condition, a detection matches only
 * configurations that set it.
 */
final class OptionAbsent implements OptionCondition
{
    public function matches(Array_|null $config, ArrayItem|null $option, string $class, Scope $scope): bool
    {
        return $option === null;
    }
}
