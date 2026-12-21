<?php

declare(strict_types=1);

namespace yii\leap\rules\condition;

use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PHPStan\Analyser\Scope;
use yii\leap\config\ArrayItems;

/**
 * Matches configurations that provably lack another option than the detected one, or set it to `null`, an empty
 * string or an empty array.
 */
final readonly class OtherOptionEmpty implements OptionCondition
{
    /**
     * @param string $key Key of the other option.
     */
    public function __construct(private string $key) {}

    public function matches(Array_|null $config, ArrayItem|null $option, string $class, Scope $scope): bool
    {
        if ($config === null || ArrayItems::lacks($config, $this->key)) {
            return true;
        }

        $item = ArrayItems::item($config, $this->key);

        if ($item === null) {
            return false;
        }

        $type = $scope->getType($item->value);

        return $type->isNull()->yes()
            || $type->isIterableAtLeastOnce()->no() && $type->isArray()->yes()
            || $type->getConstantScalarValues() === [''];
    }
}
