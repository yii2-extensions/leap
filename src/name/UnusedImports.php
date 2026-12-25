<?php

declare(strict_types=1);

namespace yii\leap\name;

use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\GroupUse;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\Stmt\Nop;
use PhpParser\Node\Stmt\Use_;
use PhpParser\Node\UseItem;
use PhpParser\NodeVisitor;
use Rector\NodeTypeResolver\Node\AttributeKey;
use Rector\PhpParser\Node\BetterNodeFinder;
use Rector\PhpParser\Node\FileNode;

use function array_filter;
use function in_array;
use function preg_match;
use function strtolower;

/**
 * Removes the imports of a class that a rule replaces, once the code no longer uses them.
 */
final readonly class UnusedImports
{
    public function __construct(private BetterNodeFinder $betterNodeFinder) {}

    /**
     * Returns the items of `$statement` that import `$class`.
     *
     * @return array<UseItem>
     */
    public static function of(Use_|GroupUse $statement, string $class): array
    {
        $prefix = $statement instanceof GroupUse ? $statement->prefix->toString() . '\\' : '';

        return array_filter(
            $statement->uses,
            static fn(UseItem $import): bool => strtolower($prefix . $import->name->toString()) === strtolower($class),
        );
    }

    /**
     * Removes from `$statement` the imports of `$class` whose short name or alias neither the code nor a PHPDoc comment
     * uses.
     *
     * A rule that rewrites names returns the result for each import statement, which Rector visits again after every
     * rewrite. It must not change the {@see FileNode} instead: Rector then reflects every class of the file from its
     * original positions and the text already rewritten on disk, which fails when that text is shorter.
     *
     * @param array<Node> $file Statements of the file that contains `$statement`.
     *
     * @return NodeVisitor::REMOVE_NODE|Stmt|null Statement to use instead, the instruction to remove it, or `null` without a change.
     */
    public function remove(Use_|GroupUse $statement, string $class, array $file): Stmt|int|null
    {
        $unused = array_filter(
            self::of($statement, $class),
            fn(UseItem $import): bool => !$this->isUsed($statement, $import->getAlias()->toString(), $file),
        );

        return $unused === [] ? null : self::without($statement, $unused) ?? NodeVisitor::REMOVE_NODE;
    }

    /**
     * Removes `$imports` from `$statement`.
     *
     * @param array<UseItem> $imports
     *
     * @return Stmt|null Statement to use instead, or `null` when nothing is left of it.
     */
    public static function without(Use_|GroupUse $statement, array $imports): Stmt|null
    {
        $statement->uses = array_filter(
            $statement->uses,
            static fn(UseItem $import): bool => !in_array($import, $imports, true),
        );

        if ($statement->uses !== []) {
            return $statement;
        }

        $comments = $statement->getComments();

        // The first import can carry the header comment of the file.
        return $comments === [] ? null : new Nop([AttributeKey::COMMENTS => $comments]);
    }

    private static function isDocumentedWith(Node $node, string $alias): bool
    {
        foreach ($node->getComments() as $comment) {
            if ($comment instanceof Doc && preg_match('/(?<![\w\\\\$])' . $alias . '(?!\w)/i', $comment->getText()) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * Tells whether the namespace of `$statement`, or the file without one, uses `$alias`.
     *
     * An import statement uses it only in its PHPDoc: the names that it imports are not uses.
     *
     * @param array<Node> $file
     */
    private function isUsed(Use_|GroupUse $statement, string $alias, array $file): bool
    {
        $inCode = static fn(Node $node): bool => self::isWrittenWith($node, $alias)
            || self::isDocumentedWith($node, $alias);

        foreach ($this->betterNodeFinder->findInstancesOf($file, [FileNode::class, Namespace_::class]) as $scope) {
            if (!in_array($statement, $scope->stmts, true)) {
                continue;
            }

            foreach ($scope->stmts as $stmt) {
                $isUsed = $stmt instanceof Use_ || $stmt instanceof GroupUse
                    ? self::isDocumentedWith($stmt, $alias)
                    : $this->betterNodeFinder->findFirst($stmt, $inCode) !== null;

                if ($isUsed) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Rector resolves names in place and keeps the written form in an attribute, which a name of a rewrite lacks.
     */
    private static function isWrittenWith(Node $node, string $alias): bool
    {
        $written = $node instanceof Name ? $node->getAttribute(AttributeKey::ORIGINAL_NAME) ?? $node : null;

        return $written instanceof Name
            && !$written->isFullyQualified()
            && strtolower($written->getFirst()) === strtolower($alias);
    }
}
