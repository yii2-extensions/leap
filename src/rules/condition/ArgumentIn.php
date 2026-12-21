<?php

declare(strict_types=1);

namespace yii\leap\rules\condition;

use PhpParser\Node\Expr\CallLike;
use PHPStan\Analyser\Scope;

use function in_array;

/**
 * Matches calls whose argument at a position provably has one of the given constant values.
 */
final readonly class ArgumentIn implements CallCondition
{
    /**
     * @param int $position Zero-based position of the argument.
     * @param list<bool|float|int|string|null> $values Accepted values, compared strictly.
     * @param bool $absent Whether a call without the argument matches, because the parameter default is accepted.
     */
    public function __construct(private int $position, private array $values, private bool $absent) {}

    public function matches(CallLike $call, Scope $scope): bool
    {
        $arguments = Arguments::positional($call);

        if ($arguments === null) {
            return false;
        }

        $argument = $arguments[$this->position] ?? null;

        if ($argument === null) {
            return $this->absent;
        }

        $values = $scope->getType($argument->value)->getConstantScalarValues();

        if ($values === []) {
            return false;
        }

        foreach ($values as $value) {
            if (!in_array($value, $this->values, true)) {
                return false;
            }
        }

        return true;
    }
}
