<?php

declare(strict_types=1);

namespace yii\leap\rules\condition;

use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PHPStan\Analyser\Scope;
use yii\leap\config\ArrayItems;

/**
 * Matches configurations by the value of another option than the detected one.
 */
final readonly class OtherOption implements OptionCondition
{
    /**
     * @param string $key Key of the other option.
     * @param list<bool|float|int|string|null> $values Values compared as {@see ConstantValues::all()} does.
     * @param bool $set Whether the option must be set to one of `$values`; when `false`, the option must be absent or
     * provably set to another value.
     */
    public function __construct(private string $key, private array $values, private bool $set) {}

    public function matches(Array_|null $config, ArrayItem|null $option, string $class, Scope $scope): bool
    {
        $item = $config === null ? null : ArrayItems::item($config, $this->key);

        if ($item === null) {
            return !$this->set;
        }

        return ConstantValues::all($scope->getType($item->value), $this->values, $this->set);
    }
}
