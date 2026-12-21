<?php

declare(strict_types=1);

namespace yii\leap\rules\condition;

use PhpParser\Node\Expr\CallLike;
use PHPStan\Analyser\Scope;

/**
 * Matches calls whose argument at a position is provably not an array.
 */
final readonly class ArgumentNotArray implements CallCondition
{
    /**
     * @param int $position Zero-based position of the argument.
     */
    public function __construct(private int $position) {}

    public function matches(CallLike $call, Scope $scope): bool
    {
        $argument = Arguments::positional($call)[$this->position] ?? null;

        return $argument !== null && $scope->getType($argument->value)->isArray()->no();
    }
}
