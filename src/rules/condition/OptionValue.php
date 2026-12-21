<?php

declare(strict_types=1);

namespace yii\leap\rules\condition;

use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PHPStan\Analyser\Scope;

/**
 * Matches configurations that set the detected option to one of the given constant values.
 */
final readonly class OptionValue implements OptionCondition
{
    /**
     * @param list<bool|float|int|string|null> $values Accepted values, compared as {@see ConstantValues::all()} does.
     */
    public function __construct(private array $values) {}

    public function matches(Array_|null $config, ArrayItem|null $option, string $class, Scope $scope): bool
    {
        return $option !== null && ConstantValues::all($scope->getType($option->value), $this->values, true);
    }
}
