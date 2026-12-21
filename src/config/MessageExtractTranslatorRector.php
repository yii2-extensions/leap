<?php

declare(strict_types=1);

namespace yii\leap\config;

use PhpParser\Node;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Scalar\String_;
use Rector\Rector\AbstractRector;
use Rector\RuleDoc\CodeSample\CodeSample;
use Rector\RuleDoc\Contract\DocumentedRuleInterface;
use Rector\RuleDoc\RuleDefinition;

use function assert;

/**
 * Replaces the `translator` value `'Yii::t'` of message extraction configuration with `['Yii::t', '\Yii::t']`, the
 * default of `yii\console\controllers\MessageController::$translator` since Yii 2.0.44.
 *
 * On PHP 8, PHP tokenizes `\Yii::t` as one name, so a `translator` of `'Yii::t'`, the default before Yii 2.0.44 and
 * the value that `yii message/config` writes, does not extract the messages of `\Yii::t()` calls. Every Yii 2.0.x
 * release accepts a list of translators and removes duplicate messages, so on PHP 7 the extracted messages stay the
 * same. Only the exact string `Yii::t` is replaced, in an array literal that has a `sourcePath` item, as the
 * configuration file of `yii message/extract` has, or whose `class` or `__class` item names `MessageController`.
 */
final class MessageExtractTranslatorRector extends AbstractRector implements DocumentedRuleInterface
{
    public function __construct(private readonly ConfigArray $configArray) {}

    public function getNodeTypes(): array
    {
        return [Array_::class];
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Replace the translator Yii::t of message extraction configuration with the Yii 2.0.44 default',
            [
                new CodeSample(
                    <<<'CODE_SAMPLE'
                    return ['sourcePath' => __DIR__, 'translator' => 'Yii::t'];
                    CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
                    return ['sourcePath' => __DIR__, 'translator' => ['Yii::t', '\Yii::t']];
                    CODE_SAMPLE,
                ),
            ],
        );
    }

    public function refactor(Node $node): Array_|null
    {
        assert($node instanceof Array_);

        $translator = $this->configArray->item($node, 'translator');

        if (
            !$translator?->value instanceof String_
            || $translator->value->value !== 'Yii::t'
            || (
                $this->configArray->item($node, 'sourcePath') === null
                && $this->configArray->configuredClass($node) !== 'yii\console\controllers\MessageController'
            )
        ) {
            return null;
        }

        $translator->value = new Array_([new ArrayItem(new String_('Yii::t')), new ArrayItem(new String_('\Yii::t'))]);

        return $node;
    }
}
