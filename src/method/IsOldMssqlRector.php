<?php

declare(strict_types=1);

namespace yii\leap\method;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Scalar\String_;
use Rector\Rector\AbstractRector;
use Rector\RuleDoc\CodeSample\CodeSample;
use Rector\RuleDoc\Contract\DocumentedRuleInterface;
use Rector\RuleDoc\RuleDefinition;
use yii\leap\reflection\DeclaringClass;

use function assert;

/**
 * Replaces calls to `yii\db\mssql\QueryBuilder::isOldMssql()`, deprecated since Yii 2.0.14, with the
 * `version_compare()` expression of its Yii 2.0.x implementation.
 *
 * A call is replaced only when every class of the receiver is `yii\db\mssql\QueryBuilder` or a subclass that inherits
 * `isOldMssql()` from it; subclasses that override it are left unchanged.
 *
 * The check gives the same result on Yii 2.0.x, which declares the method, and on Yii 22.0, which removes it: there, a
 * subclass that declares the method or its own `__call()` is left unchanged.
 */
final class IsOldMssqlRector extends AbstractRector implements DocumentedRuleInterface
{
    public function getNodeTypes(): array
    {
        return [MethodCall::class];
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Replace deprecated mssql QueryBuilder::isOldMssql() calls with a server version comparison',
            [
                new CodeSample(
                    <<<'CODE_SAMPLE'
                    if ($this->isOldMssql()) {
                    }
                    CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
                    if (\version_compare($this->db->getSchema()->getServerVersion(), '11', '<')) {
                    }
                    CODE_SAMPLE,
                ),
            ],
        );
    }

    public function refactor(Node $node): FuncCall|null
    {
        assert($node instanceof MethodCall);

        if (
            !$this->isName($node->name, 'isOldMssql')
            || $node->args !== []
            || !DeclaringClass::ofRemovedMethod($this->getType($node->var), 'isOldMssql', 'yii\db\mssql\QueryBuilder')
        ) {
            return null;
        }

        $serverVersion = $this->nodeFactory->createMethodCall(
            $this->nodeFactory->createMethodCall(new PropertyFetch($node->var, 'db'), 'getSchema'),
            'getServerVersion',
        );

        return new FuncCall(
            new FullyQualified('version_compare'),
            [new Arg($serverVersion), new Arg(new String_('11')), new Arg(new String_('<'))],
        );
    }
}
