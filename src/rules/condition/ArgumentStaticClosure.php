<?php

declare(strict_types=1);

namespace yii\leap\rules\condition;

use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\Closure;
use PHPStan\Analyser\Scope;

/**
 * Matches calls whose argument at a position is a closure or arrow function declared `static`.
 */
final readonly class ArgumentStaticClosure implements CallCondition
{
    /**
     * @param int $position Zero-based position of the argument.
     */
    public function __construct(private int $position) {}

    public function matches(CallLike $call, Scope $scope): bool
    {
        $value = (Arguments::positional($call)[$this->position] ?? null)?->value;

        return ($value instanceof Closure || $value instanceof ArrowFunction) && $value->static;
    }
}
