<?php

declare(strict_types=1);

namespace yii\leap\rules\condition;

use PHPStan\Type\Type;

use function in_array;
use function is_string;
use function ltrim;

/**
 * Compares the constant values of a type with expected values for the option conditions.
 */
final class ConstantValues
{
    /**
     * Returns whether `$type` has known constant scalar values that all are among `$values`, or none of them when
     * `$among` is `false`.
     *
     * Strings are compared without a leading backslash, so `'\yii\db\Command'` and `Command::class` both equal
     * `'yii\db\Command'`.
     *
     * @param list<bool|float|int|string|null> $values
     */
    public static function all(Type $type, array $values, bool $among): bool
    {
        $constants = $type->getConstantScalarValues();

        if ($constants === []) {
            return false;
        }

        foreach ($constants as $constant) {
            if (in_array(self::normalize($constant), $values, true) !== $among) {
                return false;
            }
        }

        return true;
    }

    private static function normalize(bool|float|int|string|null $value): bool|float|int|string|null
    {
        return is_string($value) ? ltrim($value, '\\') : $value;
    }
}
