<?php

declare(strict_types=1);

namespace yii\leap\constant;

use InvalidArgumentException;
use PhpParser\Node;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use Rector\Contract\Rector\ConfigurableRectorInterface;
use Rector\PHPStan\ScopeFetcher;
use Rector\Rector\AbstractRector;
use Rector\Renaming\ValueObject\RenameClassAndConstFetch;
use Rector\RuleDoc\CodeSample\ConfiguredCodeSample;
use Rector\RuleDoc\Contract\DocumentedRuleInterface;
use Rector\RuleDoc\RuleDefinition;
use yii\leap\reflection\DeclaringClass;

use function assert;
use function get_debug_type;
use function sprintf;

/**
 * Replaces fetches of a deprecated class constant, including fetches through subclasses, with a constant of another
 * class.
 *
 * A fetch is replaced only when its class, resolved through a class name, `self`, `static`, `parent` or a variable, is
 * the configured class or a subclass that inherits the constant from it. A subclass that redeclares the constant, a
 * class that does not resolve and a class expression other than a variable are left unchanged.
 *
 * The check gives the same result whether the analyzed project has a framework version that declares the constant or
 * one that removes it, such as Yii 22.0 for the console exit codes.
 */
final class ReplaceInheritedClassConstantRector extends AbstractRector implements ConfigurableRectorInterface, DocumentedRuleInterface
{
    /**
     * @var list<RenameClassAndConstFetch>
     */
    private array $renames = [];

    /**
     * @param array<mixed> $configuration List of {@see RenameClassAndConstFetch} entries.
     *
     * @throws InvalidArgumentException if an entry is not a {@see RenameClassAndConstFetch} instance.
     */
    public function configure(array $configuration): void
    {
        $renames = [];

        foreach ($configuration as $rename) {
            if (!$rename instanceof RenameClassAndConstFetch) {
                throw new InvalidArgumentException(
                    sprintf(
                        'Expected "%s" configuration entries, got "%s".',
                        RenameClassAndConstFetch::class,
                        get_debug_type($rename),
                    ),
                );
            }

            $renames[] = $rename;
        }

        $this->renames = $renames;
    }

    public function getNodeTypes(): array
    {
        return [ClassConstFetch::class];
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Replace a deprecated inherited class constant with a constant of another class',
            [
                new ConfiguredCodeSample(
                    <<<'CODE_SAMPLE'
                    return self::EXIT_CODE_NORMAL;
                    CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
                    return \yii\console\ExitCode::OK;
                    CODE_SAMPLE,
                    [new RenameClassAndConstFetch('yii\console\Controller', 'EXIT_CODE_NORMAL', 'yii\console\ExitCode', 'OK')],
                ),
            ],
        );
    }

    public function refactor(Node $node): ClassConstFetch|null
    {
        assert($node instanceof ClassConstFetch);

        $class = $node->class;

        foreach ($this->renames as $rename) {
            if (!$this->isName($node->name, $rename->getOldConstant())) {
                continue;
            }

            if (!$class instanceof Name && !$class instanceof Variable) {
                return null;
            }

            $scope = ScopeFetcher::fetch($node);
            $type = $class instanceof Name ? $scope->resolveTypeByName($class) : $scope->getType($class);
            $oldClass = $rename->getOldObjectType()->getClassName();

            return DeclaringClass::ofRemovedConstant($type, $rename->getOldConstant(), $oldClass)
                ? new ClassConstFetch(new FullyQualified($rename->getNewClass()), $rename->getNewConstant())
                : null;
        }

        return null;
    }
}
