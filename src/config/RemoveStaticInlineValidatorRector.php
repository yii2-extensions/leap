<?php

declare(strict_types=1);

namespace yii\leap\config;

use PhpParser\Node;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Static_;
use Rector\PhpParser\Node\BetterNodeFinder;
use Rector\Rector\AbstractRector;
use Rector\RuleDoc\CodeSample\CodeSample;
use Rector\RuleDoc\Contract\DocumentedRuleInterface;
use Rector\RuleDoc\RuleDefinition;

use function array_shift;
use function assert;

/**
 * Removes `static` from closures used as inline validators in `rules()`, which Yii 2.0.36 binds to the validated
 * model.
 *
 * From Yii 2.0.36, `yii\validators\InlineValidator` calls `Closure::bindTo()` with the model, which fails for a static
 * closure: PHP warns "Cannot bind an instance to a static closure" and returns `null`, so validation fails. A closure
 * or arrow function is changed only when it is the second item of an array literal whose first two items have no key,
 * the position of the validator in a rule, inside the `rules()` method of a `yii\base\Model` subclass. Removing
 * `static` keeps the behavior on every Yii release only when the closure does not depend on the object it is bound to,
 * so closures that use `$this`, `static`, `get_called_class()` or static variables are left unchanged.
 */
final class RemoveStaticInlineValidatorRector extends AbstractRector implements DocumentedRuleInterface
{
    public function __construct(private readonly BetterNodeFinder $betterNodeFinder) {}

    public function getNodeTypes(): array
    {
        return [Class_::class];
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Remove static from closures used as inline validators, which Yii 2.0.36 binds to the model',
            [
                new CodeSample(
                    <<<'CODE_SAMPLE'
                    class Post extends \yii\base\Model
                    {
                        public function rules()
                        {
                            return [['title', static function ($attribute) {}]];
                        }
                    }
                    CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
                    class Post extends \yii\base\Model
                    {
                        public function rules()
                        {
                            return [['title', function ($attribute) {}]];
                        }
                    }
                    CODE_SAMPLE,
                ),
            ],
        );
    }

    public function refactor(Node $node): Class_|null
    {
        assert($node instanceof Class_);

        $rules = $node->getMethod('rules');
        $classReflection = $this->fetchClassLikeReflection($node);

        if (
            $rules === null
            || $classReflection === null
            || !$classReflection->isSubclassOf('yii\base\Model')
        ) {
            return null;
        }

        $changed = false;

        foreach ($this->betterNodeFinder->findInstanceOf((array) $rules->stmts, Array_::class) as $rule) {
            $validator = $this->inlineValidator($rule);

            if ($validator !== null && $validator->static && $this->isUnbound($validator)) {
                $validator->static = false;
                $changed = true;
            }
        }

        return $changed ? $node : null;
    }

    /**
     * Returns the closure or arrow function that `$rule` names as its validator, or `null` without one.
     */
    private function inlineValidator(Array_ $rule): Closure|ArrowFunction|null
    {
        $items = $rule->items;
        $attributes = array_shift($items);
        $validator = array_shift($items);

        if ($attributes === null || $validator === null || $attributes->key !== null || $validator->key !== null) {
            return null;
        }

        return $validator->value instanceof Closure || $validator->value instanceof ArrowFunction
            ? $validator->value
            : null;
    }

    /**
     * Returns whether `$closure` uses neither the object nor the class it is bound to, nor static variables, which
     * `Closure::bindTo()` copies.
     */
    private function isUnbound(Closure|ArrowFunction $closure): bool
    {
        return $this->betterNodeFinder->findFirst(
            $closure,
            fn(Node $node): bool => $this->isNames($node, ['this', 'get_called_class'])
                || ($node instanceof Name && $node->toLowerString() === 'static')
                || $node instanceof Static_,
        ) === null;
    }
}
