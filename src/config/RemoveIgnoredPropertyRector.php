<?php

declare(strict_types=1);

namespace yii\leap\config;

use InvalidArgumentException;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt\Expression;
use PhpParser\NodeVisitor;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use Rector\Contract\Rector\ConfigurableRectorInterface;
use Rector\PHPStan\ScopeFetcher;
use Rector\Rector\AbstractRector;
use Rector\RuleDoc\CodeSample\ConfiguredCodeSample;
use Rector\RuleDoc\Contract\DocumentedRuleInterface;
use Rector\RuleDoc\RuleDefinition;
use yii\leap\reflection\DeclaringClass;

use function assert;
use function get_debug_type;
use function sprintf;

/**
 * Removes configuration of deprecated properties that the framework ignores.
 *
 * A property is removed from:
 *
 * - a configuration array with a `class` or `__class` item that names the declaring class or a subclass that does not
 *   redeclare the property;
 * - the configuration array passed as the first argument of `new` for such a class;
 * - an assignment statement on a variable or property whose type provably is such a class.
 *
 * Values and receivers with possible side effects are kept, and so are arrays without a class item, such as
 * application component configuration identified only by its component ID.
 *
 * The check gives the same result on Yii 2.0.x, which declares the property, and on Yii 22.0, which removes it: there,
 * a subclass that declares the property, a `set` method for it or its own `__set()` is left unchanged. A behavior that
 * provides a property of the same name at runtime cannot be seen.
 */
final class RemoveIgnoredPropertyRector extends AbstractRector implements ConfigurableRectorInterface, DocumentedRuleInterface
{
    /**
     * @var list<IgnoredProperty>
     */
    private array $ignoredProperties = [];

    public function __construct(
        private readonly ConfigArray $configArray,
    ) {}

    /**
     * @param array<mixed> $configuration List of {@see IgnoredProperty} entries.
     *
     * @throws InvalidArgumentException if an entry is not an {@see IgnoredProperty} instance.
     */
    public function configure(array $configuration): void
    {
        $ignoredProperties = [];

        foreach ($configuration as $ignoredProperty) {
            if (!$ignoredProperty instanceof IgnoredProperty) {
                throw new InvalidArgumentException(
                    sprintf(
                        'Expected "%s" configuration entries, got "%s".',
                        IgnoredProperty::class,
                        get_debug_type($ignoredProperty),
                    ),
                );
            }

            $ignoredProperties[] = $ignoredProperty;
        }

        $this->ignoredProperties = $ignoredProperties;
    }

    public function getNodeTypes(): array
    {
        return [Array_::class, New_::class, Expression::class];
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Remove configuration of deprecated properties that the framework ignores',
            [
                new ConfiguredCodeSample(
                    <<<'CODE_SAMPLE'
                    $target = ['class' => \yii\log\FileTarget::class, 'rotateByCopy' => false];
                    CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
                    $target = ['class' => \yii\log\FileTarget::class];
                    CODE_SAMPLE,
                    [new IgnoredProperty('yii\log\FileTarget', 'rotateByCopy')],
                ),
            ],
        );
    }

    public function refactor(Node $node): Node|int|null
    {
        if ($node instanceof Expression) {
            return $this->isIgnoredAssignment($node) ? NodeVisitor::REMOVE_NODE : null;
        }

        if ($node instanceof New_) {
            $config = $node->getArgs()[0] ?? null;

            return $config !== null
                && $config->value instanceof Array_
                && $this->removeIgnored($config->value, $this->getType($node))
                ? $node
                : null;
        }

        assert($node instanceof Array_);

        $class = $this->configArray->configuredClass($node);

        return $class !== null && $this->removeIgnored($node, new ObjectType($class)) ? $node : null;
    }

    private function isIgnoredAssignment(Expression $expression): bool
    {
        $assign = $expression->expr;

        if (!$assign instanceof Assign || !$assign->var instanceof PropertyFetch) {
            return false;
        }

        $propertyFetch = $assign->var;

        foreach ($this->ignoredProperties as $ignoredProperty) {
            if (
                $this->isName($propertyFetch->name, $ignoredProperty->property)
                && DeclaringClass::ofRemovedProperty(
                    $this->getType($propertyFetch->var),
                    $ignoredProperty->property,
                    $ignoredProperty->class,
                )
            ) {
                return $this->isInertReceiver($propertyFetch->var) && !SideEffect::in($assign->expr);
            }
        }

        return false;
    }

    /**
     * Returns whether reading `$receiver` runs no code: an expression without side effects, or a property of `$this`
     * that the class declares, which PHP reads without calling `__get()`.
     */
    private function isInertReceiver(Expr $receiver): bool
    {
        if (!SideEffect::in($receiver)) {
            return true;
        }

        return $receiver instanceof PropertyFetch
            && $receiver->var instanceof Variable
            && $this->isName($receiver->var, 'this')
            && $receiver->name instanceof Identifier
            && ScopeFetcher::fetch($receiver)->getClassReflection()?->hasNativeProperty($receiver->name->name) === true;
    }

    /**
     * Removes the ignored property items without side effects from `$array`, configured for an instance of `$type`.
     *
     * @return bool Whether an item was removed.
     */
    private function removeIgnored(Array_ $array, Type $type): bool
    {
        $removed = false;

        foreach ($this->ignoredProperties as $ignoredProperty) {
            $item = $this->configArray->item($array, $ignoredProperty->property);

            if (
                $item === null
                || SideEffect::in($item->value)
                || !DeclaringClass::ofRemovedProperty($type, $ignoredProperty->property, $ignoredProperty->class)
            ) {
                continue;
            }

            $this->configArray->remove($array, $item);
            $removed = true;
        }

        return $removed;
    }
}
