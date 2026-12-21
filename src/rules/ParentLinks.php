<?php

declare(strict_types=1);

namespace yii\leap\rules;

use PhpParser\Node;
use PhpParser\NodeVisitorAbstract;
use WeakMap;

use function array_pop;
use function count;

/**
 * Links every node of a parsed file to its parent, so the detection rules can tell in which position a node appears.
 *
 * PHPStan passes expressions to rules after their sub-expressions and keeps no parent references. As a service
 * implementing `PhpParser\NodeVisitor`, this visitor runs in the PHPStan parser on every file before the analysis.
 * Nodes that PHPStan creates during the analysis have no parent.
 */
final class ParentLinks extends NodeVisitorAbstract
{
    /**
     * Parent of each linked node, `null` for a top-level statement.
     *
     * @var WeakMap<Node, Node|null>|null
     */
    private static WeakMap|null $parents = null;

    /**
     * Nodes from the file root to the node being entered.
     *
     * @var list<Node>
     */
    private array $stack = [];

    public function enterNode(Node $node): null
    {
        self::$parents ??= new WeakMap();
        self::$parents[$node] = $this->stack[count($this->stack) - 1] ?? null;
        $this->stack[] = $node;

        return null;
    }

    public function leaveNode(Node $node): null
    {
        array_pop($this->stack);

        return null;
    }

    /**
     * Returns the parent of `$node`, or `null` for a top-level statement or a node that the parser did not link.
     */
    public static function of(Node $node): Node|null
    {
        return self::$parents[$node] ?? null;
    }
}
