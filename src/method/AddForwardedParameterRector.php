<?php

declare(strict_types=1);

namespace yii\leap\method;

use InvalidArgumentException;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Rector\Contract\Rector\ConfigurableRectorInterface;
use Rector\PhpParser\Node\BetterNodeFinder;
use Rector\Rector\AbstractRector;
use Rector\RuleDoc\CodeSample\ConfiguredCodeSample;
use Rector\RuleDoc\Contract\DocumentedRuleInterface;
use Rector\RuleDoc\RuleDefinition;
use yii\leap\reflection\Ancestor;

use function assert;
use function count;
use function get_debug_type;
use function sprintf;

/**
 * Appends an optional parameter that a newer Yii release adds to a framework method to the overrides of that method,
 * and forwards it in their `parent::` calls.
 *
 * On the release that adds the parameter, an override with fewer parameters than the framework method is incompatible,
 * a fatal error on PHP 8: Yii 2.0.49 adds `$default` to `select()`, Yii 22.0 adds `$db` to the Active Record
 * population methods. The parameter, with a `null` default, is appended to a method in a subclass of the configured
 * class, or of a class that uses the configured trait, when the method has exactly the parameters it had before, none
 * of them variadic, and its body does not use a variable of the same name. Inside that method, outside nested closures
 * and classes, every `parent::` call of the same method that passes exactly those arguments by position also receives
 * the new parameter, so the override keeps behaving like the framework method it calls. An extra optional parameter is
 * also compatible with the framework method of earlier releases, which ignores a forwarded argument it does not
 * declare.
 *
 * Overrides that already declare more parameters, including the new one, are left unchanged. Calls other than
 * `parent::` are not changed: the framework passes the parameter itself. The class hierarchy is checked through
 * reflection of classes and traits that every supported release declares, never through the signature of the
 * installed framework method.
 */
final class AddForwardedParameterRector extends AbstractRector implements ConfigurableRectorInterface, DocumentedRuleInterface
{
    /**
     * @var list<ForwardedParameter>
     */
    private array $forwardedParameters = [];

    public function __construct(private readonly BetterNodeFinder $betterNodeFinder) {}

    /**
     * @param array<mixed> $configuration List of {@see ForwardedParameter} entries.
     *
     * @throws InvalidArgumentException if an entry is not a {@see ForwardedParameter} instance.
     */
    public function configure(array $configuration): void
    {
        $forwardedParameters = [];

        foreach ($configuration as $forwardedParameter) {
            if (!$forwardedParameter instanceof ForwardedParameter) {
                throw new InvalidArgumentException(
                    sprintf(
                        'Expected "%s" configuration entries, got "%s".',
                        ForwardedParameter::class,
                        get_debug_type($forwardedParameter),
                    ),
                );
            }

            $forwardedParameters[] = $forwardedParameter;
        }

        $this->forwardedParameters = $forwardedParameters;
    }

    public function getNodeTypes(): array
    {
        return [Class_::class];
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Append the optional parameter that a newer Yii release adds to a framework method to its overrides and forward it',
            [
                new ConfiguredCodeSample(
                    <<<'CODE_SAMPLE'
                    class Post extends \yii\db\ActiveRecord
                    {
                        public static function populateRecord($record, $row)
                        {
                            parent::populateRecord($record, $row);
                        }
                    }
                    CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
                    class Post extends \yii\db\ActiveRecord
                    {
                        public static function populateRecord($record, $row, $db = null)
                        {
                            parent::populateRecord($record, $row, $db);
                        }
                    }
                    CODE_SAMPLE,
                    [new ForwardedParameter('yii\db\ActiveRecord', 'populateRecord', 2, 'db')],
                ),
            ],
        );
    }

    public function refactor(Node $node): Class_|null
    {
        assert($node instanceof Class_);

        $classReflection = $this->fetchClassLikeReflection($node);

        if ($classReflection === null) {
            return null;
        }

        $changed = false;

        foreach ($node->getMethods() as $classMethod) {
            foreach ($this->forwardedParameters as $forwardedParameter) {
                if (
                    $this->isName($classMethod, $forwardedParameter->method)
                    && $this->acceptsParameter($classMethod, $forwardedParameter)
                    && Ancestor::isInherited($classReflection, $forwardedParameter->class)
                ) {
                    $this->addParameter($classMethod, $forwardedParameter);
                    $changed = true;
                }
            }
        }

        return $changed ? $node : null;
    }

    /**
     * Returns whether `$classMethod` has the parameters of the method before the release that adds the new one, and uses
     * the new name neither for one of them nor in its body.
     */
    private function acceptsParameter(ClassMethod $classMethod, ForwardedParameter $forwardedParameter): bool
    {
        if (count($classMethod->params) !== $forwardedParameter->position) {
            return false;
        }

        foreach ($classMethod->params as $param) {
            if ($param->variadic || $this->isName($param->var, $forwardedParameter->name)) {
                return false;
            }
        }

        return $this->betterNodeFinder->findVariableOfName((array) $classMethod->stmts, $forwardedParameter->name)
            === null;
    }

    private function addParameter(ClassMethod $classMethod, ForwardedParameter $forwardedParameter): void
    {
        $classMethod->params[] = new Param(
            new Variable($forwardedParameter->name),
            new ConstFetch(new Name('null')),
        );

        foreach ($this->betterNodeFinder->findInstancesOfInFunctionLikeScoped($classMethod, StaticCall::class) as $call) {
            if ($this->isParentCall($call, $forwardedParameter)) {
                $call->args[] = new Arg(new Variable($forwardedParameter->name));
            }
        }
    }

    /**
     * Returns whether `$call` calls the parent method with exactly the arguments it took before the release that adds the
     * new parameter, all passed by position.
     */
    private function isParentCall(StaticCall $call, ForwardedParameter $forwardedParameter): bool
    {
        if (
            !$call->class instanceof Name
            || $call->class->toLowerString() !== 'parent'
            || !$this->isName($call->name, $forwardedParameter->method)
            || $call->isFirstClassCallable()
            || count($call->args) !== $forwardedParameter->position
        ) {
            return false;
        }

        foreach ($call->getArgs() as $arg) {
            if ($arg->unpack || $arg->name !== null) {
                return false;
            }
        }

        return true;
    }
}
