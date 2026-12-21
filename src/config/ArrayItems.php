<?php

declare(strict_types=1);

namespace yii\leap\config;

use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Scalar\String_;
use PHPStan\Type\Constant\ConstantStringType;
use PHPStan\Type\Type;

use function array_map;
use function count;
use function ltrim;

/**
 * Reads items of Yii configuration arrays and the class names their values evaluate to, for both the Rector rules
 * and the PHPStan detection rules.
 */
final class ArrayItems
{
    /**
     * Returns the item of `$array` that names its class, or `null` without one.
     *
     * An array with both a `class` and a `__class` item also returns `null`: `Yii::createObject()` gives `__class`
     * precedence, while `yii\di\Container::set()` keeps `class`.
     */
    public static function classItem(Array_ $array): ArrayItem|null
    {
        $classItem = self::item($array, 'class');
        $dunderClassItem = self::item($array, '__class');

        if ($dunderClassItem === null) {
            return $classItem;
        }

        return $classItem === null ? $dunderClassItem : null;
    }

    /**
     * Returns the class name or validator alias that a value of type `$type` provably is, or `null` when the type is
     * not a single known string.
     *
     * Accepts constant strings with one known value, from which a leading backslash is removed, and `class-string`
     * types of one known class, such as the type of `Foo::class`.
     */
    public static function className(Type $type): string|null
    {
        $constantStrings = $type->getConstantStrings();
        $names = $constantStrings === []
            ? $type->getClassStringObjectType()->getObjectClassNames()
            : array_map(
                static fn(ConstantStringType $constantString): string => ltrim($constantString->getValue(), '\\'),
                $constantStrings,
            );

        return count($names) === 1 ? $names[0] : null;
    }

    /**
     * Returns the item of `$array` whose key is the string literal `$key`, or `null` without one.
     */
    public static function item(Array_ $array, string $key): ArrayItem|null
    {
        foreach ($array->items as $item) {
            if ($item->key instanceof String_ && $item->key->value === $key) {
                return $item;
            }
        }

        return null;
    }
}
