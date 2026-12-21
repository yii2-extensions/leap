<?php

declare(strict_types=1);

namespace yii\leap\rules\condition;

use PhpParser\Node\Expr\CallLike;
use PHPStan\Analyser\Scope;

use function preg_match;

/**
 * Matches calls whose argument at a position is a constant string, each possible value of which matches a pattern.
 */
final readonly class ArgumentMatches implements CallCondition
{
    /**
     * @param int $position Zero-based position of the argument.
     * @param string $pattern Regular expression that every possible value must match.
     */
    public function __construct(private int $position, private string $pattern) {}

    public function matches(CallLike $call, Scope $scope): bool
    {
        $argument = Arguments::positional($call)[$this->position] ?? null;

        if ($argument === null) {
            return false;
        }

        $strings = $scope->getType($argument->value)->getConstantStrings();

        if ($strings === []) {
            return false;
        }

        foreach ($strings as $string) {
            if (preg_match($this->pattern, $string->getValue()) !== 1) {
                return false;
            }
        }

        return true;
    }
}
