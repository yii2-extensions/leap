<?php

declare(strict_types=1);

namespace yii\leap\name;

use PhpParser\Node;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\GroupUse;
use PhpParser\Node\Stmt\Use_;
use Rector\Rector\AbstractRector;
use Rector\RuleDoc\CodeSample\CodeSample;
use Rector\RuleDoc\Contract\DocumentedRuleInterface;
use Rector\RuleDoc\RuleDefinition;

use function assert;

/**
 * Replaces `yii\base\InvalidParamException`, deprecated since Yii 2.0.14, with `yii\base\InvalidArgumentException` in
 * `new` expressions and `extends` clauses.
 *
 * On Yii 2.0.x `InvalidArgumentException` extends `InvalidParamException`, so the new instances and subclasses are
 * still caught by every existing `catch (InvalidParamException $e)` block. The declaration of
 * `InvalidArgumentException` itself keeps its parent. Type references such as `catch`,
 * `instanceof`, parameter types and `::class` are left unchanged: replacing them would stop matching the exceptions
 * that other code still throws as `InvalidParamException`. An import that nothing uses any longer is removed, see
 * {@see UnusedImports}.
 */
final class InvalidParamExceptionRector extends AbstractRector implements DocumentedRuleInterface
{
    private const string INVALID_ARGUMENT_EXCEPTION = 'yii\base\InvalidArgumentException';
    private const string INVALID_PARAM_EXCEPTION = 'yii\base\InvalidParamException';

    public function __construct(private readonly UnusedImports $unusedImports) {}

    public function getNodeTypes(): array
    {
        return [
            Use_::class,
            GroupUse::class,
            New_::class,
            Class_::class,
        ];
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Replace deprecated InvalidParamException with InvalidArgumentException in new expressions and extends clauses',
            [
                new CodeSample(
                    <<<'CODE_SAMPLE'
                    throw new \yii\base\InvalidParamException('Invalid value.');
                    CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
                    throw new \yii\base\InvalidArgumentException('Invalid value.');
                    CODE_SAMPLE,
                ),
            ],
        );
    }

    public function refactor(Node $node): Stmt|New_|int|null
    {
        if ($node instanceof Use_ || $node instanceof GroupUse) {
            return $this->unusedImports->remove($node, self::INVALID_PARAM_EXCEPTION, $this->getFile()->getNewStmts());
        }

        if ($node instanceof New_) {
            if (!$this->isName($node->class, self::INVALID_PARAM_EXCEPTION)) {
                return null;
            }

            $node->class = new FullyQualified(self::INVALID_ARGUMENT_EXCEPTION);

            return $node;
        }

        assert($node instanceof Class_);

        if (
            $node->extends === null
            || !$this->isName($node->extends, self::INVALID_PARAM_EXCEPTION)
            || $this->isName($node, self::INVALID_ARGUMENT_EXCEPTION)
        ) {
            return null;
        }

        $node->extends = new FullyQualified(self::INVALID_ARGUMENT_EXCEPTION);

        return $node;
    }
}
