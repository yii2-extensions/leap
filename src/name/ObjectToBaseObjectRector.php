<?php

declare(strict_types=1);

namespace yii\leap\name;

use PhpParser\Node;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\GroupUse;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\Stmt\Use_;
use PhpParser\Node\UseItem;
use Rector\PhpParser\Node\BetterNodeFinder;
use Rector\PhpParser\Node\FileNode;
use Rector\Rector\AbstractRector;
use Rector\RuleDoc\CodeSample\CodeSample;
use Rector\RuleDoc\Contract\DocumentedRuleInterface;
use Rector\RuleDoc\RuleDefinition;

use function array_filter;
use function assert;
use function strtolower;

/**
 * Replaces `yii\base\Object` as the parent class with `yii\base\BaseObject`, as Yii 2.0.50 requires after removing the
 * compatibility class, and removes imports of `yii\base\Object` that no name uses any longer.
 *
 * `yii\base\Object` is an empty subclass of `yii\base\BaseObject` on Yii 2.0.13 to 2.0.49, so a class that extends
 * `yii\base\BaseObject` instead has the same members. Names are matched as written, through imports and aliases,
 * without reflection, because PHP 7.2 and later cannot declare a class named `Object`. An unaliased import of
 * `yii\base\Object` is a compile error on those PHP versions, so it is removed once no name in the namespace uses it.
 * Other references, such as `instanceof` checks, type declarations, `new`, `::class`, strings and PHPDoc, are left
 * unchanged: the classes that extended `yii\base\Object` no longer match them, and `yii\base\BaseObject` would also
 * match every framework object.
 */
final class ObjectToBaseObjectRector extends AbstractRector implements DocumentedRuleInterface
{
    private const string OBJECT = 'yii\base\Object';

    public function __construct(private readonly BetterNodeFinder $betterNodeFinder) {}

    public function getNodeTypes(): array
    {
        return [FileNode::class];
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Replace the parent class yii\base\Object, removed in Yii 2.0.50, with yii\base\BaseObject',
            [
                new CodeSample(
                    <<<'CODE_SAMPLE'
                    use yii\base\Object;

                    class Settings extends Object
                    {
                    }
                    CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
                    class Settings extends \yii\base\BaseObject
                    {
                    }
                    CODE_SAMPLE,
                ),
            ],
        );
    }

    public function refactor(Node $node): FileNode|null
    {
        assert($node instanceof FileNode);

        // Imports apply to the statements of their namespace, or of the file without one.
        $scopes = $node->isNamespaced()
            ? array_filter($node->stmts, static fn(Stmt $stmt): bool => $stmt instanceof Namespace_)
            : [$node];
        $changed = false;

        foreach ($scopes as $scope) {
            $changed = $this->refactorScope($scope) || $changed;
        }

        return $changed ? $node : null;
    }

    /**
     * Replaces the parent class `yii\base\Object` in the statements of `$scope`, then removes its unused imports.
     *
     * @return bool Whether `$scope` changed.
     */
    private function refactorScope(FileNode|Namespace_ $scope): bool
    {
        $changed = false;

        foreach ($this->betterNodeFinder->findInstanceOf($scope->stmts, Class_::class) as $class) {
            if ($class->extends !== null && $this->isName($class->extends, self::OBJECT)) {
                $class->extends = new FullyQualified('yii\base\BaseObject');
                $changed = true;
            }
        }

        // Names in other imports, such as an alias of the same class, do not keep an import in use.
        $code = array_filter(
            $scope->stmts,
            static fn(Stmt $stmt): bool => !$stmt instanceof Use_ && !$stmt instanceof GroupUse,
        );

        if (
            $this->betterNodeFinder->findFirst(
                $code,
                fn(Node $name): bool => $name instanceof Name && $this->isName($name, self::OBJECT),
            ) !== null
        ) {
            return $changed;
        }

        $stmts = [];

        foreach ($scope->stmts as $stmt) {
            if ($stmt instanceof Use_ || $stmt instanceof GroupUse) {
                $stmt->uses = $this->withoutObject(
                    $stmt->uses,
                    $stmt instanceof GroupUse ? $stmt->prefix->toString() . '\\' : '',
                    $changed,
                );

                if ($stmt->uses === []) {
                    continue;
                }
            }

            $stmts[] = $stmt;
        }

        $scope->stmts = $stmts;

        return $changed;
    }

    /**
     * Returns `$useItems` without the imports of `yii\base\Object`, and sets `$changed` when it removes one.
     *
     * @param array<UseItem> $useItems
     * @param string $prefix Prefix of a grouped import with its trailing backslash, or an empty string.
     *
     * @return list<UseItem>
     */
    private function withoutObject(array $useItems, string $prefix, bool &$changed): array
    {
        $kept = [];

        foreach ($useItems as $useItem) {
            if (strtolower($prefix . $useItem->name->toString()) === strtolower(self::OBJECT)) {
                $changed = true;
            } else {
                $kept[] = $useItem;
            }
        }

        return $kept;
    }
}
