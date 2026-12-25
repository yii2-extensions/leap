<?php

declare(strict_types=1);

namespace yii\leap\config;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\GroupUse;
use PhpParser\Node\Stmt\Use_;
use Rector\Rector\AbstractRector;
use Rector\RuleDoc\CodeSample\CodeSample;
use Rector\RuleDoc\Contract\DocumentedRuleInterface;
use Rector\RuleDoc\RuleDefinition;
use yii\leap\name\UnusedImports;

use function assert;

/**
 * Replaces `yii\caching\ApcCache` configured for APCu with `yii\caching\ApcuCache`, which replaces it in Yii 22.0.
 *
 * Yii 22.0 removes `ApcCache` and its `useApcu` property. The rule rewrites:
 *
 * - a configuration array whose single `class` or `__class` item names `ApcCache` as a string literal or a `::class`
 *   constant and that sets `useApcu` to `true`: the item names `ApcuCache` and `useApcu` is removed;
 * - the same configuration array passed as the first argument of `new ApcCache()`;
 * - a configuration array of `ApcuCache` that still sets `useApcu` to `true`: `useApcu` is removed.
 *
 * `ApcCache` without `useApcu`, or with any value other than `true`, uses the legacy APC extension, which has no
 * replacement in Yii 22.0, and is left unchanged. So are subclasses of `ApcCache`, class names given through other
 * expressions, and type references such as `instanceof`. An import of `ApcCache` that nothing uses any longer is
 * removed, see {@see UnusedImports}. Matching is by name, so it does not depend on the installed
 * Yii version.
 */
final class ApcCacheToApcuCacheRector extends AbstractRector implements DocumentedRuleInterface
{
    private const string APC_CACHE = 'yii\caching\ApcCache';
    private const string APCU_CACHE = 'yii\caching\ApcuCache';

    public function __construct(
        private readonly ConfigArray $configArray,
        private readonly UnusedImports $unusedImports,
    ) {}

    public function getNodeTypes(): array
    {
        return [
            Use_::class,
            GroupUse::class,
            Array_::class,
            New_::class,
        ];
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Replace ApcCache configured for APCu with ApcuCache and remove the useApcu option',
            [
                new CodeSample(
                    <<<'CODE_SAMPLE'
                    'cache' => ['class' => \yii\caching\ApcCache::class, 'useApcu' => true],
                    CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
                    'cache' => ['class' => \yii\caching\ApcuCache::class],
                    CODE_SAMPLE,
                ),
            ],
        );
    }

    public function refactor(Node $node): Node|int|null
    {
        if ($node instanceof Use_ || $node instanceof GroupUse) {
            return $this->unusedImports->remove($node, self::APC_CACHE, $this->getFile()->getNewStmts());
        }

        if ($node instanceof New_) {
            $config = $node->getArgs()[0] ?? null;

            if (
                $config === null
                || !$config->value instanceof Array_
                || !$this->isName($node->class, self::APC_CACHE)
                || !$this->removeUseApcu($config->value)
            ) {
                return null;
            }

            $node->class = new FullyQualified(self::APCU_CACHE);

            return $node;
        }

        assert($node instanceof Array_);

        $classItem = $this->configArray->classItem($node);

        if ($classItem === null) {
            return null;
        }

        $class = $this->configArray->className($classItem->value);

        if ($class === self::APCU_CACHE) {
            return $this->removeUseApcu($node) ? $node : null;
        }

        if ($class !== self::APC_CACHE) {
            return null;
        }

        $value = $this->renamedClassValue($classItem->value);

        if ($value === null || !$this->removeUseApcu($node)) {
            return null;
        }

        $classItem->value = $value;

        return $node;
    }

    /**
     * Removes a `useApcu` item that is provably `true` and has no side effect from `$array`.
     *
     * @return bool Whether the item was removed.
     */
    private function removeUseApcu(Array_ $array): bool
    {
        $useApcu = $this->configArray->item($array, 'useApcu');

        if ($useApcu === null || SideEffect::in($useApcu->value) || !$this->getType($useApcu->value)->isTrue()->yes()) {
            return false;
        }

        $this->configArray->remove($array, $useApcu);

        return true;
    }

    /**
     * Returns `$value` rewritten to name `ApcuCache` in the same form, or `null` when it is neither a string literal
     * nor a `::class` constant.
     *
     * `$object::class` never reaches this method: {@see ConfigArray::className()} does not resolve it to one class.
     */
    private function renamedClassValue(Expr $value): Expr|null
    {
        if ($value instanceof String_) {
            return new String_(self::APCU_CACHE);
        }

        return $value instanceof ClassConstFetch && $this->isName($value->name, 'class')
            ? new ClassConstFetch(new FullyQualified(self::APCU_CACHE), 'class')
            : null;
    }
}
