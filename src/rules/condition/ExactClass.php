<?php

declare(strict_types=1);

namespace yii\leap\rules\condition;

use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PHPStan\Analyser\Scope;

use function strcasecmp;

/**
 * Matches configurations of exactly the given class, not of a subclass.
 */
final readonly class ExactClass implements OptionCondition
{
    /**
     * @param string $class Configured class.
     */
    public function __construct(private string $class) {}

    public function matches(Array_|null $config, ArrayItem|null $option, string $class, Scope $scope): bool
    {
        return strcasecmp($class, $this->class) === 0;
    }
}
