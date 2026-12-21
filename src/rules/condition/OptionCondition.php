<?php

declare(strict_types=1);

namespace yii\leap\rules\condition;

use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PHPStan\Analyser\Scope;

/**
 * Restricts a configuration or class reference detection to configurations whose options are affected by the change.
 */
interface OptionCondition
{
    /**
     * Returns whether the configuration satisfies the condition.
     *
     * @param Array_|null $config Configuration array, or `null` for an object created without one.
     * @param ArrayItem|null $option Item of the detected option, or `null` when the detection has no option or the
     * configuration lacks it.
     * @param string $class Class that the configuration creates.
     * @param Scope $scope Scope in which the configuration is analyzed.
     */
    public function matches(Array_|null $config, ArrayItem|null $option, string $class, Scope $scope): bool;
}
