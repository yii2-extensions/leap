<?php

declare(strict_types=1);

namespace yii\leap\constant;

use InvalidArgumentException;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Scalar\String_;
use Rector\Contract\Rector\ConfigurableRectorInterface;
use Rector\PHPStan\ScopeFetcher;
use Rector\Rector\AbstractRector;
use Rector\RuleDoc\CodeSample\ConfiguredCodeSample;
use Rector\RuleDoc\Contract\DocumentedRuleInterface;
use Rector\RuleDoc\RuleDefinition;
use yii\leap\reflection\DeclaringClass;

use function assert;
use function get_debug_type;
use function is_int;
use function sprintf;

/**
 * Replaces fetches of a class constant that Yii 22.0 removes with the literal value it holds on Yii 2.0.x.
 *
 * A fetch is replaced only when its class, resolved through a class name, `self`, `static`, `parent` or a variable, is
 * the configured class or a subclass that does not declare the constant itself. The check passes whether the analyzed
 * project has Yii 2.0.x, which declares the constant, or Yii 22.0, which does not. A class that does not resolve and a
 * class expression other than a variable are left unchanged.
 */
final class InlineRemovedClassConstantRector extends AbstractRector implements ConfigurableRectorInterface, DocumentedRuleInterface
{
    /**
     * @var list<RemovedClassConstant>
     */
    private array $removedClassConstants = [];

    /**
     * @param array<mixed> $configuration List of {@see RemovedClassConstant} entries.
     *
     * @throws InvalidArgumentException if an entry is not a {@see RemovedClassConstant} instance.
     */
    public function configure(array $configuration): void
    {
        $removedClassConstants = [];

        foreach ($configuration as $removedClassConstant) {
            if (!$removedClassConstant instanceof RemovedClassConstant) {
                throw new InvalidArgumentException(
                    sprintf(
                        'Expected "%s" configuration entries, got "%s".',
                        RemovedClassConstant::class,
                        get_debug_type($removedClassConstant),
                    ),
                );
            }

            $removedClassConstants[] = $removedClassConstant;
        }

        $this->removedClassConstants = $removedClassConstants;
    }

    public function getNodeTypes(): array
    {
        return [ClassConstFetch::class];
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Replace a class constant removed in Yii 22.0 with the literal value it holds on Yii 2.0.x',
            [
                new ConfiguredCodeSample(
                    <<<'CODE_SAMPLE'
                    $length = \yii\web\Request::CSRF_MASK_LENGTH;
                    CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
                    $length = 8;
                    CODE_SAMPLE,
                    [new RemovedClassConstant('yii\web\Request', 'CSRF_MASK_LENGTH', 8)],
                ),
            ],
        );
    }

    public function refactor(Node $node): Expr|null
    {
        assert($node instanceof ClassConstFetch);

        $class = $node->class;

        foreach ($this->removedClassConstants as $removedClassConstant) {
            if (!$this->isName($node->name, $removedClassConstant->constant)) {
                continue;
            }

            if (!$class instanceof Name && !$class instanceof Variable) {
                return null;
            }

            $scope = ScopeFetcher::fetch($node);
            $type = $class instanceof Name ? $scope->resolveTypeByName($class) : $scope->getType($class);

            return DeclaringClass::ofRemovedConstant($type, $removedClassConstant->constant, $removedClassConstant->class)
                ? $this->literal($removedClassConstant->value)
                : null;
        }

        return null;
    }

    private function literal(int|string $value): Int_|String_
    {
        return is_int($value) ? new Int_($value) : new String_($value);
    }
}
