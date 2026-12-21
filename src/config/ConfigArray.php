<?php

declare(strict_types=1);

namespace yii\leap\config;

use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use Rector\NodeTypeResolver\NodeTypeResolver;

/**
 * Reads Yii configuration arrays: items by literal string key and the class named by a `class` or `__class` item.
 */
final readonly class ConfigArray
{
    public function __construct(private NodeTypeResolver $nodeTypeResolver) {}

    /**
     * Returns the item of `$array` that names its class, or `null` without one.
     *
     * An array with both a `class` and a `__class` item also returns `null`: `Yii::createObject()` gives `__class`
     * precedence, while `yii\di\Container::set()` keeps `class`.
     */
    public function classItem(Array_ $array): ArrayItem|null
    {
        return ArrayItems::classItem($array);
    }

    /**
     * Returns the class name or validator alias that `$expr` provably evaluates to, or `null` when its value is not
     * a single known string.
     *
     * Accepts string literals and constants with one known string value, from which a leading backslash is removed,
     * and `class-string` expressions of one known class, such as `Foo::class`.
     */
    public function className(Expr $expr): string|null
    {
        return ArrayItems::className($this->nodeTypeResolver->getType($expr));
    }

    /**
     * Returns the class that `$array` configures through its {@see classItem()}, or `null` without one.
     */
    public function configuredClass(Array_ $array): string|null
    {
        $classItem = $this->classItem($array);

        return $classItem === null ? null : $this->className($classItem->value);
    }

    /**
     * Returns the item of `$array` whose key is the string literal `$key`, or `null` without one.
     */
    public function item(Array_ $array, string $key): ArrayItem|null
    {
        return ArrayItems::item($array, $key);
    }

    /**
     * Removes `$item` from `$array`.
     */
    public function remove(Array_ $array, ArrayItem $item): void
    {
        $items = [];

        foreach ($array->items as $candidate) {
            if ($candidate !== $item) {
                $items[] = $candidate;
            }
        }

        $array->items = $items;
    }
}
