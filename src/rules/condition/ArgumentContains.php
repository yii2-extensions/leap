<?php

declare(strict_types=1);

namespace yii\leap\rules\condition;

use PhpParser\Node\Expr\CallLike;
use PHPStan\Analyser\Scope;
use PHPStan\Type\Constant\ConstantArrayType;
use PHPStan\Type\Type;

use function in_array;
use function preg_match;

/**
 * Matches calls whose argument at a position is a constant array, each possible value of which holds a string that
 * matches a pattern.
 */
final readonly class ArgumentContains implements CallCondition
{
    /**
     * @param int $position Zero-based position of the argument.
     * @param string $pattern Regular expression that every possible value of one required string element of every
     * possible array must match.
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
            if (!$this->contains($array)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Returns whether `$array` has a required element that is a string whose every possible value matches.
     */
    private function contains(ConstantArrayType $array): bool
    {
        $optionalKeys = $array->getOptionalKeys();

        foreach ($array->getValueTypes() as $index => $type) {
            if (!in_array($index, $optionalKeys, true) && $this->matchesEveryValue($type)) {
                return true;
            }
        }

        return false;
    }

    private function matchesEveryValue(Type $type): bool
    {
        $strings = $type->getConstantStrings();

        // A type that is not constant strings only has none.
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
