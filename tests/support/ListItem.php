<?php

declare(strict_types=1);

namespace yii\leap\tests\support;

use PHPUnit\Framework\Assert;

/**
 * Reads list items in assertions, failing the test when the item is missing.
 */
final class ListItem
{
    /**
     * @template T
     *
     * @param array<int, T> $items
     *
     * @return T
     */
    public static function at(array $items, int $index): mixed
    {
        return $items[$index] ?? Assert::fail("Item $index is missing.");
    }
}
