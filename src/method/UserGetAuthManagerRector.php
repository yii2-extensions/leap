<?php

declare(strict_types=1);

namespace yii\leap\method;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticPropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name\FullyQualified;
use PHPStan\Type\TypeCombinator;
use Rector\Rector\AbstractRector;
use Rector\RuleDoc\CodeSample\CodeSample;
use Rector\RuleDoc\Contract\DocumentedRuleInterface;
use Rector\RuleDoc\RuleDefinition;
use yii\leap\reflection\DeclaringClass;

use function assert;
use function in_array;

/**
 * Replaces calls to `yii\web\User::getAuthManager()`, deprecated since Yii 2.0.9, with
 * `Yii::$app->getAuthManager()`, which is the body of its Yii 2.0.x implementation.
 *
 * `getAccessChecker()` is not a drop-in replacement for the call: it returns `yii\web\User::$accessChecker` when that
 * property is set. A call is replaced only when the receiver is a variable, usually `$this`, of a subclass of
 * `yii\web\User` that inherits `getAuthManager()` from it. A receiver typed as `yii\web\User` itself, including the
 * call in `getAccessChecker()`, is left unchanged, because it dispatches to whatever override the runtime class
 * declares. Overrides of `getAuthManager()` are left unchanged as well, because renaming them to
 * `getAccessChecker()` would ignore `yii\web\User::$accessChecker`.
 *
 * The check gives the same result on Yii 2.0.x, which declares the method, and on Yii 22.0, which removes it: there, a
 * subclass that declares the method or its own `__call()` is left unchanged.
 */
final class UserGetAuthManagerRector extends AbstractRector implements DocumentedRuleInterface
{
    private const string USER = 'yii\web\User';

    public function getNodeTypes(): array
    {
        return [MethodCall::class];
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Replace deprecated web User::getAuthManager() calls with the application auth manager',
            [
                new CodeSample(
                    <<<'CODE_SAMPLE'
                    $authManager = $this->getAuthManager();
                    CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
                    $authManager = \Yii::$app->getAuthManager();
                    CODE_SAMPLE,
                ),
            ],
        );
    }

    public function refactor(Node $node): MethodCall|null
    {
        assert($node instanceof MethodCall);

        if (
            !$this->isName($node->name, 'getAuthManager')
            || $node->args !== []
            || !$node->var instanceof Variable
        ) {
            return null;
        }

        $type = $this->getType($node->var);

        if (
            in_array(self::USER, $type->getObjectClassNames(), true)
            || TypeCombinator::containsNull($type)
            || !DeclaringClass::ofRemovedMethod($type, 'getAuthManager', self::USER)
        ) {
            return null;
        }

        return $this->nodeFactory->createMethodCall(
            new StaticPropertyFetch(new FullyQualified('Yii'), 'app'),
            'getAuthManager',
        );
    }
}
