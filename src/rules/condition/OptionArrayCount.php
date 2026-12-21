<?php

declare(strict_types=1);

namespace yii\leap\rules\condition;

use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PHPStan\Analyser\Scope;

use function count;

/**
 * Matches configurations that set the detected option to a constant array with at least the given number of required
 * items.
 */
final readonly class OptionArrayCount implements OptionCondition
{
    /**
     * @param int $minimum Minimum number of items.
     */
    public function __construct(private int $minimum) {}

    public function matches(Array_|null $config, ArrayItem|null $option, string $class, Scope $scope): bool
    {
        if ($option === null) {
            return false;
        }

        $arrays = $scope->getType($option->value)->getConstantArrays();

        if ($arrays === []) {
            return false;
        }

        foreach ($arrays as $array) {
            if (count($array->getValueTypes()) - count($array->getOptionalKeys()) < $this->minimum) {
                return false;
            }
        }

        return true;
    }
}
