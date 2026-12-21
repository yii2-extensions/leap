<?php

declare(strict_types=1);

namespace yii\leap\rules;

use PhpParser\Node;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp\Concat;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\Include_;
use PhpParser\Node\Scalar\MagicConst\Dir;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use yii\leap\rules\condition\TextCondition;

use function preg_match;

/**
 * Reports string literals and included paths that name aliases, files, views or DSNs that a Yii release removes.
 *
 * Handles {@see Context::Text}, for string literals other than array keys, and {@see Context::Include}, for the path
 * of `include` and `require` expressions. A detection matches when its regular expression matches the literal value,
 * or the path in which a constant reads as `{NAME}` and `__DIR__` as `{__DIR__}`.
 *
 * @implements Rule<Node>
 */
final class StringLiteralRule extends DetectionRule implements Rule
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
        if ($node instanceof Include_) {
            $path = $this->path($node->expr);

            return $path === null ? [] : $this->report(Context::Include, $path, null, "Include of '$path'", $node);
        }

        if (!$node instanceof String_) {
            return [];
        }

        $item = ParentLinks::of($node);

        return $item instanceof ArrayItem && $item->key === $node
            ? []
            : $this->report(Context::Text, $node->value, $node, "String '$node->value'", $node);
    }

    /**
     * @param list<object> $conditions
     */
    private function holds(array $conditions, String_|null $string): bool
    {
        foreach ($conditions as $condition) {
            if (!$condition instanceof TextCondition || $string === null || !$condition->matches($string)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Returns the text of the include path `$expr`, or `null` when a part is neither a literal, a constant nor
     * `__DIR__`.
     */
    private function path(Expr $expr): string|null
    {
        if ($expr instanceof Concat) {
            $left = $this->path($expr->left);
            $right = $this->path($expr->right);

            return $left === null || $right === null ? null : $left . $right;
        }

        return match (true) {
            $expr instanceof String_ => $expr->value,
            $expr instanceof ConstFetch => "{{$expr->name->toString()}}",
            $expr instanceof Dir => '{__DIR__}',
            default => null,
        };
    }

    /**
     * @param String_|null $string Literal that the text conditions check, or `null` for an include path.
     *
     * @return list<IdentifierRuleError>
     */
    private function report(Context $context, string $text, String_|null $string, string $subject, Node $node): array
    {
        $errors = [];

        foreach ($this->registry->in($context) as $detection) {
            if (preg_match($detection->member, $text) !== 1 || !$this->holds($detection->conditions, $string)) {
                continue;
            }

            $errors[] = $this->registry->error(
                $detection,
                $subject,
                $node->getStartLine(),
                $this->holds($detection->setConditions, $string),
            );
        }

        return $errors;
    }
}
