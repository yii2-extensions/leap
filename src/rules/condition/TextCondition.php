<?php

declare(strict_types=1);

namespace yii\leap\rules\condition;

use PhpParser\Node\Scalar\String_;

/**
 * Restricts a text detection to string literals in a given position.
 */
interface TextCondition
{
    /**
     * Returns whether the string literal `$string` satisfies the condition.
     */
    public function matches(String_ $string): bool;
}
