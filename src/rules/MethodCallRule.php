<?php

declare(strict_types=1);

namespace yii\leap\rules;

use PhpParser\Node;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\BinaryOp\Identical;
use PhpParser\Node\Expr\BinaryOp\NotIdentical;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use yii\leap\config\ArrayItems;
use yii\leap\rules\condition\CallCondition;

use function array_shift;
use function count;
use function preg_match;
use function sprintf;
use function strcasecmp;

/**
 * Reports calls of framework methods that a Yii release removes or changes, and callables naming them.
 *
 * Handles {@see Context::Call}, {@see Context::NullsafeCall}, {@see Context::StaticCall}, {@see Context::Callable}
 * and {@see Context::IntegerComparison}. A call is reported only when every class of its receiver reaches the
 * framework method, as {@see Members::reachesMethod()} proves; a receiver of unknown type is never reported. The
 * method call that PHPStan analyzes in place of a nullsafe call is skipped, so the nullsafe call is reported once.
 *
 * @implements Rule<Node>
 */
final class MethodCallRule extends DetectionRule implements Rule
{
    public function getNodeType(): string
    {
        return Node::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if ($node instanceof MethodCall || $node instanceof NullsafeMethodCall) {
            if (
                !$node->name instanceof Identifier
                || $node->isFirstClassCallable()
                || $node->getAttribute('virtualNullsafeMethodCall') === true
            ) {
                return [];
            }

            [$type, $assumed] = $this->receiver->ofExpr($node->var, $scope);

            return $this->report(
                $node instanceof MethodCall ? Context::Call : Context::NullsafeCall,
                $node->name->name,
                $type,
                $assumed,
                $node,
                $scope,
                'Call to %s',
                $node->getStartLine(),
            );
        }

        if ($node instanceof StaticCall) {
            if (!$node->name instanceof Identifier || $node->isFirstClassCallable()) {
                return [];
            }

            $type = $node->class instanceof Name
                ? $this->receiver->ofName($node->class, $scope)
                : $scope->getType($node->class)->getObjectTypeOrClassStringObjectType();

            return $this->report(
                Context::StaticCall,
                $node->name->name,
                $type,
                null,
                $node,
                $scope,
                'Call to %s',
                $node->getStartLine(),
            );
        }

        if ($node instanceof Identical || $node instanceof NotIdentical) {
            return [
                ...$this->comparison($node->left, $node->right, $scope),
                ...$this->comparison($node->right, $node->left, $scope),
            ];
        }

        if ($node instanceof Array_) {
            return $this->callableArray($node, $scope);
        }

        return $node instanceof String_ ? $this->callableString($node, $scope) : [];
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function callableArray(Array_ $array, Scope $scope): array
    {
        $items = $array->items;
        $class = array_shift($items);
        $method = array_shift($items);

        if ($items !== [] || !$this->isListItem($class) || !$this->isListItem($method)) {
            return [];
        }

        $methods = $scope->getType($method->value)->getConstantStrings();

        if (count($methods) !== 1) {
            return [];
        }

        $classType = $scope->getType($class->value);
        $className = ArrayItems::className($classType);
        $type = $className === null ? $classType : new ObjectType($this->receiver->className($className));

        return $this->report(
            Context::Callable,
            $methods[0]->getValue(),
            $type,
            null,
            null,
            $scope,
            'Callable %s',
            $array->getStartLine(),
        );
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function callableString(String_ $string, Scope $scope): array
    {
        if (preg_match('/^\\\\?(?<class>[A-Za-z_][\w\\\\]*)::(?<method>[A-Za-z_]\w*)$/', $string->value, $matches) !== 1) {
            return [];
        }

        return $this->report(
            Context::Callable,
            $matches['method'],
            new ObjectType($this->receiver->className($matches['class'])),
            null,
            null,
            $scope,
            'Callable %s',
            $string->getStartLine(),
        );
    }

    /**
     * Returns the findings for `$call` compared strictly with `$other` when `$other` is an integer.
     *
     * @return list<IdentifierRuleError>
     */
    private function comparison(Expr $call, Expr $other, Scope $scope): array
    {
        if (
            !($call instanceof MethodCall || $call instanceof NullsafeMethodCall)
            || !$call->name instanceof Identifier
            || $call->isFirstClassCallable()
            || !$scope->getType($other)->isInteger()->yes()
        ) {
            return [];
        }

        [$type, $assumed] = $this->receiver->ofExpr($call->var, $scope);

        return $this->report(
            Context::IntegerComparison,
            $call->name->name,
            $type,
            $assumed,
            $call,
            $scope,
            'Strict comparison of %s with an integer',
            $call->getStartLine(),
        );
    }

    /**
     * Returns whether `$call` satisfies every call condition of `$conditions`; a callable satisfies none.
     *
     * @param list<object> $conditions
     */
    private function holds(array $conditions, CallLike|null $call, Scope $scope): bool
    {
        foreach ($conditions as $condition) {
            if (!$condition instanceof CallCondition || $call === null || !$condition->matches($call, $scope)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Returns whether `$item` is a positional, by-value item, as in a callable array.
     *
     * @phpstan-assert-if-true ArrayItem $item
     */
    private function isListItem(ArrayItem|null $item): bool
    {
        return $item !== null && $item->key === null && !$item->byRef && !$item->unpack;
    }

    /**
     * Returns the findings of the detections at `$context` for the method `$method` on `$type`.
     *
     * @param ObjectType|null $assumed Type assumed for a component receiver, checked when `$type` does not prove the
     * method.
     * @param CallLike|null $call Call whose arguments the call conditions check, or `null` for a callable.
     * @param string $subject Format of the finding subject, receiving `Class::method()`.
     * @param int $line Line of the finding.
     *
     * @return list<IdentifierRuleError>
     */
    private function report(
        Context $context,
        string $method,
        Type $type,
        ObjectType|null $assumed,
        CallLike|null $call,
        Scope $scope,
        string $subject,
        int $line,
    ): array {
        $errors = [];

        foreach ($this->registry->in($context) as $detection) {
            if (strcasecmp($detection->member, $method) !== 0 || !$this->holds($detection->conditions, $call, $scope)) {
                continue;
            }

            $proven = Members::reachesMethod($type, $detection);

            if (!$proven && ($assumed === null || !Members::reachesMethod($assumed, $detection))) {
                continue;
            }

            $errors[] = $this->registry->error(
                $detection,
                sprintf($subject, "$detection->class::$detection->member()"),
                $line,
                $proven && $this->holds($detection->setConditions, $call, $scope),
            );
        }

        return $errors;
    }
}
