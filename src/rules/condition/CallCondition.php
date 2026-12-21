<?php

declare(strict_types=1);

namespace yii\leap\rules\condition;

use PhpParser\Node\Expr\CallLike;
use PHPStan\Analyser\Scope;

/**
 * Restricts a method detection to calls whose arguments show that the call is affected by the change.
 */
interface CallCondition
{
    /**
     * Returns whether `$call`, analyzed in `$scope`, satisfies the condition.
     */
    public function matches(CallLike $call, Scope $scope): bool;
}
