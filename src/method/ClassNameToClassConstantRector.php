<?php

declare(strict_types=1);

namespace yii\leap\method;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use Rector\PHPStan\ScopeFetcher;
use Rector\Rector\AbstractRector;
use Rector\RuleDoc\CodeSample\CodeSample;
use Rector\RuleDoc\Contract\DocumentedRuleInterface;
use Rector\RuleDoc\RuleDefinition;
use yii\leap\reflection\DeclaringClass;

use function assert;

/**
 * Replaces calls to `yii\base\BaseObject::className()`, deprecated since Yii 2.0.14, with the `::class` constant.
 *
 * `className()` returns the late static binding class, so `self::className()`, `static::className()` and
 * `parent::className()` become `static::class`. `Foo::className()` becomes `Foo::class`, and `$object::className()`
 * becomes `get_class($object)` when `$object` is provably an object. Every rewrite requires that the class inherits
 * `className()` from `yii\base\BaseObject`; classes that override it, unknown classes and string receivers are left
 * unchanged.
 */
final class ClassNameToClassConstantRector extends AbstractRector implements DocumentedRuleInterface
{
    private const string BASE_OBJECT = 'yii\base\BaseObject';

    public function getNodeTypes(): array
    {
        return [StaticCall::class];
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Replace deprecated BaseObject::className() calls with the ::class constant',
            [
                new CodeSample(
                    <<<'CODE_SAMPLE'
                    $class = User::className();
                    $current = static::className();
                    CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
                    $class = User::class;
                    $current = static::class;
                    CODE_SAMPLE,
                ),
            ],
        );
    }

    public function refactor(Node $node): ClassConstFetch|FuncCall|null
    {
        assert($node instanceof StaticCall);

        if (!$this->isName($node->name, 'className') || $node->args !== []) {
            return null;
        }

        $scope = ScopeFetcher::fetch($node);
        $class = $node->class;
        $type = $class instanceof Name ? $scope->resolveTypeByName($class) : $scope->getType($class);

        if (!DeclaringClass::ofMethod($type, 'className', self::BASE_OBJECT)) {
            return null;
        }

        if (!$class instanceof Name) {
            return new FuncCall(new FullyQualified('get_class'), [new Arg($class)]);
        }

        return new ClassConstFetch($class->isSpecialClassName() ? new Name('static') : $class, 'class');
    }
}
