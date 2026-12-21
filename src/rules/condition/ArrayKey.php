<?php

declare(strict_types=1);

namespace yii\leap\rules\condition;

use PhpParser\Node\ArrayItem;
use PhpParser\Node\Scalar\String_;
use yii\leap\rules\ParentLinks;

/**
 * Matches string literals that are the value of an array item with the given key.
 */
final readonly class ArrayKey implements TextCondition
{
    /**
     * @param string $key Key of the item.
     */
    public function __construct(private string $key) {}

    public function matches(String_ $string): bool
    {
        $item = ParentLinks::of($string);

        return $item instanceof ArrayItem
            && $item->value === $string
            && $item->key instanceof String_
            && $item->key->value === $this->key;
    }
}
