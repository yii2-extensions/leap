<?php

declare(strict_types=1);

namespace yii\leap\config;

use PhpParser\Node;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Scalar\String_;
use Rector\DeadCode\SideEffect\SideEffectNodeDetector;
use Rector\Rector\AbstractRector;
use Rector\RuleDoc\CodeSample\CodeSample;
use Rector\RuleDoc\Contract\DocumentedRuleInterface;
use Rector\RuleDoc\RuleDefinition;

use function assert;
use function count;
use function in_array;

/**
 * Replaces the `comboNotUnique` option of `yii\validators\UniqueValidator`, deprecated since Yii 2.0.10, with
 * `message`, or removes it where Yii 2.0.x ignores it.
 *
 * Yii 2.0.x uses `comboNotUnique` as the message only when `message` is `null` and `targetAttribute` is an array of
 * more than one attribute. The rule applies to validation rule arrays of the `unique` type and to configuration arrays
 * whose `class` or `__class` item is `yii\validators\UniqueValidator`:
 *
 * - without `message` and with a literal `targetAttribute` array of more than one item, the key becomes `message`;
 * - with a `message` that is provably not `null`, or with a single, string or missing `targetAttribute`, the option
 *   has no effect and is removed unless its value has side effects.
 *
 * Any other `targetAttribute` or `message` expression leaves the array unchanged.
 */
final class UniqueValidatorComboNotUniqueRector extends AbstractRector implements DocumentedRuleInterface
{
    private const string UNIQUE_VALIDATOR = 'yii\validators\UniqueValidator';

    public function __construct(
        private readonly ConfigArray $configArray,
        private readonly SideEffectNodeDetector $sideEffectNodeDetector,
    ) {}

    public function getNodeTypes(): array
    {
        return [Array_::class];
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Replace the deprecated UniqueValidator comboNotUnique option with message',
            [
                new CodeSample(
                    <<<'CODE_SAMPLE'
                    [['a1', 'a2'], 'unique', 'targetAttribute' => ['a1', 'a2'], 'comboNotUnique' => 'Taken.'];
                    CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
                    [['a1', 'a2'], 'unique', 'targetAttribute' => ['a1', 'a2'], 'message' => 'Taken.'];
                    CODE_SAMPLE,
                ),
            ],
        );
    }

    public function refactor(Node $node): Array_|null
    {
        assert($node instanceof Array_);

        $comboNotUnique = $this->configArray->item($node, 'comboNotUnique');

        if ($comboNotUnique === null || !$this->configuresUniqueValidator($node)) {
            return null;
        }

        $message = $this->configArray->item($node, 'message');

        if ($message !== null) {
            return $this->getType($message->value)->isNull()->no() ? $this->removeOption($node, $comboNotUnique) : null;
        }

        $targetAttribute = $this->configArray->item($node, 'targetAttribute')?->value;

        if (!$targetAttribute instanceof Array_) {
            return $targetAttribute === null || $targetAttribute instanceof String_
                ? $this->removeOption($node, $comboNotUnique)
                : null;
        }

        $count = $this->countItems($targetAttribute);

        if ($count === null) {
            return null;
        }

        if ($count > 1) {
            $comboNotUnique->key = new String_('message');

            return $node;
        }

        return $this->removeOption($node, $comboNotUnique);
    }

    private function configuresUniqueValidator(Array_ $array): bool
    {
        if ($this->configArray->configuredClass($array) === self::UNIQUE_VALIDATOR) {
            return true;
        }

        $type = $array->items[1] ?? null;

        if ($type === null || $type->key !== null) {
            return false;
        }

        return in_array($this->configArray->className($type->value), ['unique', self::UNIQUE_VALIDATOR], true);
    }

    /**
     * Returns the number of items of `$array`, or `null` when an unpacked item makes it unknown.
     */
    private function countItems(Array_ $array): int|null
    {
        foreach ($array->items as $item) {
            if ($item->unpack) {
                return null;
            }
        }

        return count($array->items);
    }

    private function removeOption(Array_ $array, ArrayItem $comboNotUnique): Array_|null
    {
        if ($this->sideEffectNodeDetector->detect($comboNotUnique->value)) {
            return null;
        }

        $this->configArray->remove($array, $comboNotUnique);

        return $array;
    }
}
