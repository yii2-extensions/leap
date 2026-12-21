<?php

declare(strict_types=1);

namespace yii\leap\method;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name\FullyQualified;
use Rector\Rector\AbstractRector;
use Rector\RuleDoc\CodeSample\CodeSample;
use Rector\RuleDoc\Contract\DocumentedRuleInterface;
use Rector\RuleDoc\RuleDefinition;
use yii\leap\reflection\DeclaringClass;

use function assert;
use function count;

/**
 * Replaces calls to the `yii\db\QueryBuilder::build*Condition()` methods, deprecated since Yii 2.0.14, with the
 * `buildCondition()` call that their Yii 2.0.x implementation makes.
 *
 * - `buildHashCondition($condition, $params)` becomes `buildCondition(new HashCondition($condition), $params)`.
 *   Passing the array directly would not be equivalent: an empty array builds `''` instead of `'()'`, and an array
 *   with the key `0` is parsed as the operator format.
 * - `buildAndCondition()`, `buildNotCondition()`, `buildBetweenCondition()`, `buildInCondition()`,
 *   `buildLikeCondition()`, `buildExistsCondition()` and `buildSimpleCondition()` with `($operator, $operands,
 *   $params)` become `buildCondition([$operator, ...], $params)`. A literal operand list without keys is inlined;
 *   any other operand expression is wrapped as `array_merge([$operator], $operands)`, which reproduces the
 *   `array_unshift()` of the original implementation.
 *
 * A call is replaced only when every class of the receiver is `yii\db\QueryBuilder` or a subclass that inherits the
 * method from it, and the call passes exactly the positional arguments of the method. Overrides, named or unpacked
 * arguments and first-class callables are left unchanged.
 *
 * The check gives the same result on Yii 2.0.x, which declares the methods, and on Yii 22.0, which removes them: there,
 * a subclass that declares the method or its own `__call()` is left unchanged.
 */
final class BuildConditionRector extends AbstractRector implements DocumentedRuleInterface
{
    private const string HASH_METHOD = 'buildHashCondition';

    /**
     * Deprecated methods that prepend the operator to the operands.
     */
    private const array OPERATOR_METHODS = [
        'buildAndCondition',
        'buildNotCondition',
        'buildBetweenCondition',
        'buildInCondition',
        'buildLikeCondition',
        'buildExistsCondition',
        'buildSimpleCondition',
    ];
    private const string QUERY_BUILDER = 'yii\db\QueryBuilder';

    public function getNodeTypes(): array
    {
        return [MethodCall::class];
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Replace deprecated QueryBuilder::build*Condition() calls with buildCondition()',
            [
                new CodeSample(
                    <<<'CODE_SAMPLE'
                    $sql = $queryBuilder->buildInCondition('IN', ['id', [1, 2]], $params);
                    CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
                    $sql = $queryBuilder->buildCondition(['IN', 'id', [1, 2]], $params);
                    CODE_SAMPLE,
                ),
            ],
        );
    }

    public function refactor(Node $node): MethodCall|null
    {
        assert($node instanceof MethodCall);

        $methodName = $this->matchMethodName($node);

        if ($methodName === null) {
            return null;
        }

        $args = $this->positionalArgs($node);

        if (
            $args === null
            || !DeclaringClass::ofRemovedMethod($this->getType($node->var), $methodName, self::QUERY_BUILDER)
        ) {
            return null;
        }

        if ($methodName === self::HASH_METHOD) {
            if (count($args) !== 2) {
                return null;
            }

            $condition = new New_(new FullyQualified('yii\db\conditions\HashCondition'), [$args[0]]);
            $node->args = [new Arg($condition), $args[1]];
        } else {
            if (count($args) !== 3) {
                return null;
            }

            $node->args = [new Arg($this->prependOperator($args[0], $args[1])), $args[2]];
        }

        $node->name = new Identifier('buildCondition');

        return $node;
    }

    /**
     * Returns whether `$array` lists its items without keys, references or unpacking.
     */
    private function isPlainList(Array_ $array): bool
    {
        foreach ($array->items as $item) {
            if ($item->key !== null || $item->byRef || $item->unpack) {
                return false;
            }
        }

        return true;
    }

    /**
     * Returns the deprecated method that `$call` invokes, or `null` for any other call and for first-class callables.
     */
    private function matchMethodName(MethodCall $call): string|null
    {
        if ($call->isFirstClassCallable()) {
            return null;
        }

        foreach ([self::HASH_METHOD, ...self::OPERATOR_METHODS] as $methodName) {
            if ($this->isName($call->name, $methodName)) {
                return $methodName;
            }
        }

        return null;
    }

    /**
     * Returns the arguments of `$call`, or `null` when an argument is named or unpacked.
     *
     * @return list<Arg>|null
     */
    private function positionalArgs(MethodCall $call): array|null
    {
        $args = [];

        foreach ($call->getArgs() as $arg) {
            if ($arg->name !== null || $arg->unpack) {
                return null;
            }

            $args[] = $arg;
        }

        return $args;
    }

    /**
     * Returns the operand list with the operator prepended, inlined when the operands are a literal list without keys.
     */
    private function prependOperator(Arg $operator, Arg $operands): Array_|FuncCall
    {
        $operandList = $operands->value;

        if ($operandList instanceof Array_ && $this->isPlainList($operandList)) {
            return new Array_([new ArrayItem($operator->value), ...$operandList->items]);
        }

        return new FuncCall(
            new FullyQualified('array_merge'),
            [new Arg(new Array_([new ArrayItem($operator->value)])), $operands],
        );
    }
}
