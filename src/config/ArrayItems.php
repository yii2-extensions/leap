<?php

declare(strict_types=1);

namespace yii\leap\config;

use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Scalar\String_;
use PHPStan\Type\Constant\ConstantStringType;
use PHPStan\Type\Type;

use function array_map;
use function count;
use function in_array;
use function is_numeric;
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
     * precedence, while `yii\di\Container::set()` keeps `class`. So does an array in which either key is repeated
     * or may come from an unpacked array or a key that is not a literal.
     */
    public static function classItem(Array_ $array): ArrayItem|null
    {
        if (self::lacks($array, '__class')) {
            return self::item($array, 'class');
        }

        return self::lacks($array, 'class') ? self::item($array, '__class') : null;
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
     * Returns the number of entries of `$array`, or `null` when it is unknown: an item is unpacked, a key is not a
     * string literal, or a key is repeated or numeric and may therefore replace another entry.
     */
    public static function entryCount(Array_ $array): int|null
    {
        $keys = [];

        foreach ($array->items as $item) {
            if ($item->unpack) {
                return null;
            }

            if ($item->key === null) {
                continue;
            }

            if (!$item->key instanceof String_ || is_numeric($item->key->value) || in_array($item->key->value, $keys, true)) {
                return null;
            }

            $keys[] = $item->key->value;
        }

        return count($array->items);
    }

    /**
     * Returns the item of `$array` whose key is the string literal `$key`, or `null` when no single item provably
     * holds that key.
     *
     * The result is `null` for an array without the key, and also for an array whose effective value of the key is
     * unknown: one that repeats the key, unpacks another array or has a key that is not a string or integer literal.
     * Use {@see lacks()} to tell a missing key from an unknown one.
     */
    public static function item(Array_ $array, string $key): ArrayItem|null
    {
        $items = self::literalItems($array, $key);

        return $items !== null && count($items) === 1 ? $items[0] : null;
    }

    /**
     * Returns whether `$array` provably has no item with the key `$key`: every key is a string or integer literal,
     * none of them is `$key`, and no other array is unpacked into it.
     */
    public static function lacks(Array_ $array, string $key): bool
    {
        return self::literalItems($array, $key) === [];
    }

    /**
     * Returns the items of `$array` whose key is the string literal `$key`, or `null` when an unpacked item or a key
     * that is not a literal may hold that key as well.
     *
     * @return list<ArrayItem>|null
     */
    private static function literalItems(Array_ $array, string $key): array|null
    {
        $items = [];

        foreach ($array->items as $item) {
            if ($item->unpack || ($item->key !== null && !$item->key instanceof String_ && !$item->key instanceof Int_)) {
                return null;
            }

            if ($item->key instanceof String_ && $item->key->value === $key) {
                $items[] = $item;
            }
        }

        return $items;
    }
}
