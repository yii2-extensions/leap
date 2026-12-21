<?php

declare(strict_types=1);

namespace yii\leap\method;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\BinaryOp\Concat;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Scalar\String_;
use Rector\Rector\AbstractRector;
use Rector\RuleDoc\CodeSample\CodeSample;
use Rector\RuleDoc\Contract\DocumentedRuleInterface;
use Rector\RuleDoc\RuleDefinition;

use function assert;

/**
 * Replaces calls to `Yii::powered()`, deprecated since Yii 2.0.14 and removed in Yii 22.0, with the translation call
 * that is its Yii 2.0.x implementation.
 *
 * The replacement renders the same HTML on Yii 2.0.x and on Yii 22.0, including any translation of the `yii`
 * category that the application provides. Only calls without arguments on `Yii` or `yii\BaseYii`, matched by name
 * because Yii 2.0.x does not autoload `Yii.php`, are replaced; `self::`, `static::` and `parent::` calls and
 * callables are left unchanged.
 */
final class InlinePoweredRector extends AbstractRector implements DocumentedRuleInterface
{
    public function getNodeTypes(): array
    {
        return [StaticCall::class];
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Replace deprecated Yii::powered() calls with the translation call they return',
            [
                new CodeSample(
                    <<<'CODE_SAMPLE'
                    echo Yii::powered();
                    CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
                    echo \Yii::t('yii', 'Powered by {yii}', ['yii' => '<a href="https://www.yiiframework.com/" rel="external">' . \Yii::t('yii', 'Yii Framework') . '</a>']);
                    CODE_SAMPLE,
                ),
            ],
        );
    }

    public function refactor(Node $node): StaticCall|null
    {
        assert($node instanceof StaticCall);

        if (
            !$this->isName($node->name, 'powered')
            || $node->args !== []
            || !$node->class instanceof Name
            || !$this->isNames($node->class, ['Yii', 'yii\BaseYii'])
        ) {
            return null;
        }

        $link = new Concat(
            new Concat(
                new String_('<a href="https://www.yiiframework.com/" rel="external">'),
                $this->translate('Yii Framework', []),
            ),
            new String_('</a>'),
        );

        return $this->translate('Powered by {yii}', [new Arg(new Array_([new ArrayItem($link, new String_('yii'))]))]);
    }

    /**
     * @param list<Arg> $extraArgs
     */
    private function translate(string $message, array $extraArgs): StaticCall
    {
        return new StaticCall(
            new FullyQualified('Yii'),
            't',
            [new Arg(new String_('yii')), new Arg(new String_($message)), ...$extraArgs],
        );
    }
}
