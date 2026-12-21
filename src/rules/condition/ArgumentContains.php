<?php

declare(strict_types=1);

namespace yii\leap\rules\condition;

use PhpParser\Node\Expr\CallLike;
use PHPStan\Analyser\Scope;

use function preg_match;

/**
 * Matches calls whose argument at a position is a constant array, each possible value of which holds a string that
 * matches a pattern.
 */
final readonly class ArgumentContains implements CallCondition
{
    /**
     * @param int $position Zero-based position of the argument.
     * @param string $pattern Regular expression that one string value of every possible array must match.
     */
    public function __construct(private int $position, private string $pattern) {}

    public function matches(CallLike $call, Scope $scope): bool
    {
        $argument = Arguments::positional($call)[$this->position] ?? null;

        if ($argument === null) {
            return false;
        }

        $arrays = $scope->getType($argument->value)->getConstantArrays();

        if ($arrays === []) {
            return false;
        }

        foreach ($arrays as $array) {
            if (!$this->contains($array->getValueTypes())) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<\PHPStan\Type\Type> $types
     */
    private function contains(array $types): bool
    {
        foreach ($types as $type) {
            foreach ($type->getConstantStrings() as $string) {
                if (preg_match($this->pattern, $string->getValue()) === 1) {
                    return true;
                }
            }
        }

        return false;
    }
}
