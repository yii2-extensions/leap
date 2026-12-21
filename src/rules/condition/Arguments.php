<?php

declare(strict_types=1);

namespace yii\leap\rules\condition;

use PhpParser\Node\Arg;
use PhpParser\Node\Expr\CallLike;

/**
 * Reads the positional arguments of a call for the call conditions.
 */
final class Arguments
{
    /**
     * Returns the arguments of `$call`, or `null` when a named or unpacked argument makes the positions unknown.
     *
     * @return array<Arg>|null
     */
    public static function positional(CallLike $call): array|null
    {
        $arguments = $call->getArgs();

        foreach ($arguments as $argument) {
            if ($argument->name !== null || $argument->unpack) {
                return null;
            }
        }

        return $arguments;
    }
}
