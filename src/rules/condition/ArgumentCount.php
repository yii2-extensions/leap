<?php

declare(strict_types=1);

namespace yii\leap\rules\condition;

use PhpParser\Node\Expr\CallLike;
use PHPStan\Analyser\Scope;

use function count;

/**
 * Matches calls with exactly the given number of positional arguments.
 */
final readonly class ArgumentCount implements CallCondition
{
    /**
     * @param int $count Number of arguments, without named or unpacked ones.
     */
    public function __construct(private int $count) {}

    public function matches(CallLike $call, Scope $scope): bool
    {
        $arguments = Arguments::positional($call);

        return $arguments !== null && count($arguments) === $this->count;
    }
}
