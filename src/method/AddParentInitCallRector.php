<?php

declare(strict_types=1);

namespace yii\leap\method;

use PhpParser\Node;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Expression;
use PHPStan\Reflection\ClassReflection;
use Rector\PhpParser\Node\BetterNodeFinder;
use Rector\Rector\AbstractRector;
use Rector\RuleDoc\CodeSample\CodeSample;
use Rector\RuleDoc\Contract\DocumentedRuleInterface;
use Rector\RuleDoc\RuleDefinition;
use yii\leap\reflection\Ancestor;

use function assert;

/**
 * Adds a `parent::init()` call at the start of `init()` overrides in controllers, which Yii 2.0.36 requires.
 *
 * From Yii 2.0.36, `yii\base\Controller::init()` resolves the `request` and `response` properties of the controller;
 * an override that does not call it leaves them as the strings `'request'` and `'response'`, so CSRF validation of
 * web controllers, `redirect()`, `asJson()` and similar methods fail. The call is added to an `init()` declared in a
 * named subclass of `yii\base\Controller` when the method has no static call of a method named `init` and the
 * `init()` inherited from the parent class is declared by `yii\base\Controller` or one of its parents. Before
 * Yii 2.0.36 that inherited method is the empty `yii\base\BaseObject::init()`, so the call changes nothing there. An
 * `init()` inherited from an application or extension class, such as `yii\rest\ActiveController::init()`, is left
 * unchanged, because calling it would add that class's own initialization.
 */
final class AddParentInitCallRector extends AbstractRector implements DocumentedRuleInterface
{
    private const string CONTROLLER = 'yii\base\Controller';

    public function __construct(private readonly BetterNodeFinder $betterNodeFinder) {}

    public function getNodeTypes(): array
    {
        return [Class_::class];
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Add the parent::init() call that Yii 2.0.36 requires at the start of init() overrides in controllers',
            [
                new CodeSample(
                    <<<'CODE_SAMPLE'
                    class PostController extends \yii\web\Controller
                    {
                        public function init()
                        {
                            $this->layout = 'post';
                        }
                    }
                    CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
                    class PostController extends \yii\web\Controller
                    {
                        public function init()
                        {
                            parent::init();
                            $this->layout = 'post';
                        }
                    }
                    CODE_SAMPLE,
                ),
            ],
        );
    }

    public function refactor(Node $node): Class_|null
    {
        assert($node instanceof Class_);

        $init = $node->getMethod('init');
        $classReflection = $this->fetchClassLikeReflection($node);

        if (
            $init === null
            || $classReflection === null
            || !$this->inheritsFrameworkInit($classReflection)
            || $this->betterNodeFinder->findFirst(
                $init,
                fn(Node $call): bool => $call instanceof StaticCall && $this->isName($call->name, 'init'),
            ) !== null
        ) {
            return null;
        }

        $init->stmts = [new Expression(new StaticCall(new Name('parent'), 'init')), ...$init->stmts ?? []];

        return $node;
    }

    /**
     * Returns whether `$classReflection` is a controller whose parent class inherits `init()` from
     * `yii\base\Controller` or one of its parents.
     */
    private function inheritsFrameworkInit(ClassReflection $classReflection): bool
    {
        return Ancestor::parentInheritsMethod($classReflection, 'init', self::CONTROLLER);
    }
}
