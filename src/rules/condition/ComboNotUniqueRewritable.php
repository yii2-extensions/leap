<?php

declare(strict_types=1);

namespace yii\leap\rules\condition;

use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use yii\leap\config\ArrayItems;
use yii\leap\config\SideEffect;

/**
 * Matches validator configurations whose `comboNotUnique` option the Rector rule `UniqueValidatorComboNotUniqueRector`
 * rewrites.
 *
 * The rule renames the option to `message` when `targetAttribute` is an array literal with a known number of entries
 * above one and the configuration provably has no `message`. It removes the option, unless its value has a side
 * effect, when a `message` item is provably not `null`, or when `targetAttribute` is absent, a string literal or an
 * array literal with at most one entry.
 */
final class ComboNotUniqueRewritable implements OptionCondition
{
    public function matches(Array_|null $config, ArrayItem|null $option, string $class, Scope $scope): bool
    {
        if ($config === null || $option === null) {
            return false;
        }

        $removable = !SideEffect::in($option->value);

        if (!ArrayItems::lacks($config, 'message')) {
            $message = ArrayItems::item($config, 'message');

            return $removable && $message !== null && $scope->getType($message->value)->isNull()->no();
        }

        if (ArrayItems::lacks($config, 'targetAttribute')) {
            return $removable;
        }

        $targetAttribute = ArrayItems::item($config, 'targetAttribute')?->value;

        if ($targetAttribute instanceof String_) {
            return $removable;
        }

        if (!$targetAttribute instanceof Array_) {
            return false;
        }

        $count = ArrayItems::entryCount($targetAttribute);

        return $count !== null && ($count > 1 || $removable);
    }
}
