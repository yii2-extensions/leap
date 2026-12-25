<?php

declare(strict_types=1);

namespace yii\leap\name;

use Closure;
use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\GroupUse;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\Stmt\Nop;
use PhpParser\Node\Stmt\Use_;
use PhpParser\Node\UseItem;
use Rector\NodeTypeResolver\Node\AttributeKey;
use Rector\PhpParser\Node\BetterNodeFinder;
use Rector\PhpParser\Node\FileNode;

use function array_filter;
use function preg_match;
use function strtolower;

/**
 * Removes the imports of a class that a rule replaces, once the code no longer uses them.
 */
final readonly class UnusedImports
{
    public function __construct(private BetterNodeFinder $betterNodeFinder) {}

    /**
     * Removes from `$file` the imports of `$class` whose short name or alias neither the code nor a PHPDoc comment uses.
     *
     * A rule that rewrites names calls it for the {@see FileNode}, which Rector visits again after every rewrite.
     *
     * @return bool Whether `$file` changed.
     */
    public function remove(FileNode $file, string $class): bool
    {
        $changed = false;

        foreach (self::scopes($file) as $scope) {
            $changed = self::removeFrom(
                $scope,
                $class,
                fn(UseItem $import): bool => $this->isUsed($scope, $import->getAlias()->toString()),
            ) || $changed;
        }

        return $changed;
    }

    /**
     * Removes the imports of `$class` for which `$isUsed` returns `false` from the statements of `$scope`.
     *
     * @param Closure(UseItem): bool $isUsed
     *
     * @return bool Whether `$scope` changed.
     */
    public static function removeFrom(FileNode|Namespace_ $scope, string $class, Closure $isUsed): bool
    {
        $changed = false;
        $stmts = [];

        foreach ($scope->stmts as $stmt) {
            if ($stmt instanceof Use_ || $stmt instanceof GroupUse) {
                $prefix = $stmt instanceof GroupUse ? $stmt->prefix->toString() . '\\' : '';
                $kept = [];

                foreach ($stmt->uses as $import) {
                    if (strtolower($prefix . $import->name->toString()) === strtolower($class) && !$isUsed($import)) {
                        $changed = true;
                    } else {
                        $kept[] = $import;
                    }
                }

                $stmt->uses = $kept;

                if ($kept === []) {
                    $comments = $stmt->getComments();

                    // The first import can carry the header comment of the file.
                    if ($comments !== []) {
                        $stmts[] = new Nop([AttributeKey::COMMENTS => $comments]);
                    }

                    continue;
                }
            }

            $stmts[] = $stmt;
        }

        $scope->stmts = $stmts;

        return $changed;
    }

    /**
     * Returns the nodes whose statements share their imports: the namespaces of `$file`, or `$file` without one.
     *
     * @return array<FileNode|Namespace_>
     */
    public static function scopes(FileNode $file): array
    {
        return $file->isNamespaced()
            ? array_filter($file->stmts, static fn(Stmt $stmt): bool => $stmt instanceof Namespace_)
            : [$file];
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

    private function isUsed(FileNode|Namespace_ $scope, string $alias): bool
    {
        $code = array_filter(
            $scope->stmts,
            static fn(Stmt $stmt): bool => !$stmt instanceof Use_ && !$stmt instanceof GroupUse,
        );

        return $this->betterNodeFinder->findFirst(
            $code,
            static fn(Node $node): bool => self::isWrittenWith($node, $alias) || self::isDocumentedWith($node, $alias),
        ) !== null;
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
