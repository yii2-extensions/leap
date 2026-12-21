<?php

declare(strict_types=1);

namespace yii\leap\rules;

use PhpParser\Node;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\AssignOp;
use PhpParser\Node\Expr\AssignRef;
use PhpParser\Node\Expr\NullsafePropertyFetch;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticPropertyFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\VarLikeIdentifier;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;

/**
 * Reports reads and assignments of framework properties that a Yii release removes or changes.
 *
 * Handles {@see Context::Fetch} and {@see Context::Assign}; an assignment includes writes to an array element of the
 * property and compound assignments. A fetch is reported only when every class of its receiver reaches the framework
 * property, as {@see Members::reachesProperty()} proves. The property fetch that PHPStan analyzes in place of a
 * nullsafe fetch is skipped, so the nullsafe fetch is reported once.
 *
 * @implements Rule<Node>
 */
final class PropertyAccessRule extends DetectionRule implements Rule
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
        if ($node instanceof PropertyFetch || $node instanceof NullsafePropertyFetch) {
            if (!$node->name instanceof Identifier || $node->getAttribute('virtualNullsafePropertyFetch') === true) {
                return [];
            }

            [$type, $assumed] = $this->receiver->ofExpr($node->var, $scope);

            return $this->report($node, $node->name->name, $type, $assumed);
        }

        if (!$node instanceof StaticPropertyFetch || !$node->name instanceof VarLikeIdentifier) {
            return [];
        }

        $type = $node->class instanceof Name
            ? $this->receiver->ofName($node->class, $scope)
            : $scope->getType($node->class)->getObjectTypeOrClassStringObjectType();

        return $this->report($node, $node->name->name, $type, null);
    }

    /**
     * Returns whether `$fetch` is the target of an assignment, directly, through array element access or as an item
     * of a destructuring assignment.
     */
    private function isAssigned(Expr $fetch): bool
    {
        $target = $fetch;
        $parent = ParentLinks::of($target);

        while (true) {
            if ($parent instanceof ArrayDimFetch && $parent->var === $target) {
                $target = $parent;
            } elseif ($parent instanceof ArrayItem && $parent->value === $target) {
                $list = ParentLinks::of($parent);

                // An array item belongs to an array or `list()` expression.
                if (!$list instanceof Expr) {
                    return false;
                }

                $target = $list;
            } else {
                break;
            }

            $parent = ParentLinks::of($target);
        }

        return ($parent instanceof Assign || $parent instanceof AssignOp || $parent instanceof AssignRef)
            && $parent->var === $target;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function report(Expr $fetch, string $property, Type $type, ObjectType|null $assumed): array
    {
        $assigned = $this->isAssigned($fetch);
        $errors = [];

        foreach ($this->registry->in($assigned ? Context::Assign : Context::Fetch) as $detection) {
            if ($detection->member !== $property) {
                continue;
            }

            $proven = Members::reachesProperty($type, $detection);

            if (!$proven && ($assumed === null || !Members::reachesProperty($assumed, $detection))) {
                continue;
            }

            $errors[] = $this->registry->error(
                $detection,
                ($assigned ? 'Assignment to ' : 'Access to ') . "$detection->class::\$$detection->member",
                $fetch->getStartLine(),
                $proven,
            );
        }

        return $errors;
    }
}
