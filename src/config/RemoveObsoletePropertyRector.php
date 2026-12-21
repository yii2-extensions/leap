<?php

declare(strict_types=1);

namespace yii\leap\config;

use InvalidArgumentException;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use Rector\Contract\Rector\ConfigurableRectorInterface;
use Rector\Rector\AbstractRector;
use Rector\RuleDoc\CodeSample\ConfiguredCodeSample;
use Rector\RuleDoc\Contract\DocumentedRuleInterface;
use Rector\RuleDoc\RuleDefinition;
use yii\leap\reflection\DeclaringClass;

use function assert;
use function get_debug_type;
use function is_string;
use function sprintf;

/**
 * Removes configuration of properties that Yii 22.0 removes, when the configured value behaves on Yii 2.0.x as
 * Yii 22.0 does without the property.
 *
 * On Yii 22.0 any value of a removed property throws `yii\base\UnknownPropertyException` when the object is
 * configured. A property is removed from:
 *
 * - a configuration array with a `class` or `__class` item that names the declaring class or a subclass that does not
 *   declare the property, a `set` method for it or its own `__set()`;
 * - the configuration array passed as the first argument of `new` for such a class;
 *
 * only when its value is a constant expression that provably equals the configured value. Any other value carried a
 * behavior that Yii 22.0 no longer offers, or may differ at runtime, and is left unchanged, as are assignments and
 * arrays without a class item, such as container definitions keyed by class name. The check passes whether the analyzed project has Yii 2.0.x, which declares the property, or
 * Yii 22.0, which does not.
 */
final class RemoveObsoletePropertyRector extends AbstractRector implements ConfigurableRectorInterface, DocumentedRuleInterface
{
    /**
     * @var list<ObsoleteProperty>
     */
    private array $obsoleteProperties = [];

    public function __construct(private readonly ConfigArray $configArray) {}

    /**
     * @param array<mixed> $configuration List of {@see ObsoleteProperty} entries.
     *
     * @throws InvalidArgumentException if an entry is not an {@see ObsoleteProperty} instance.
     */
    public function configure(array $configuration): void
    {
        $obsoleteProperties = [];

        foreach ($configuration as $obsoleteProperty) {
            if (!$obsoleteProperty instanceof ObsoleteProperty) {
                throw new InvalidArgumentException(
                    sprintf(
                        'Expected "%s" configuration entries, got "%s".',
                        ObsoleteProperty::class,
                        get_debug_type($obsoleteProperty),
                    ),
                );
            }

            $obsoleteProperties[] = $obsoleteProperty;
        }

        $this->obsoleteProperties = $obsoleteProperties;
    }

    public function getNodeTypes(): array
    {
        return [Array_::class, New_::class];
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Remove configuration of properties removed in Yii 22.0 when the value keeps the Yii 22.0 behavior',
            [
                new ConfiguredCodeSample(
                    <<<'CODE_SAMPLE'
                    'db' => ['class' => \yii\db\Connection::class, 'commandClass' => \yii\db\Command::class],
                    CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
                    'db' => ['class' => \yii\db\Connection::class],
                    CODE_SAMPLE,
                    [new ObsoleteProperty('yii\db\Connection', 'commandClass', 'yii\db\Command')],
                ),
            ],
        );
    }

    public function refactor(Node $node): Node|null
    {
        if ($node instanceof New_) {
            $config = $node->getArgs()[0] ?? null;

            return $config !== null
                && $config->value instanceof Array_
                && $this->removeObsolete($config->value, $this->getType($node))
                ? $node
                : null;
        }

        assert($node instanceof Array_);

        $class = $this->configArray->configuredClass($node);

        return $class !== null && $this->removeObsolete($node, new ObjectType($class)) ? $node : null;
    }

    /**
     * Returns whether `$expr` is a constant expression that provably equals `$value`.
     *
     * A class name must be a string literal or a constant of a named class, such as `Foo::class`; a boolean must be a constant
     * such as `false`. Other expressions are rejected even when their type is known, because they may have side
     * effects. `$object::class`, which may name a subclass at runtime, is rejected by
     * {@see ConfigArray::className()}.
     */
    private function hasValue(Expr $expr, bool|string $value): bool
    {
        if (is_string($value)) {
            return ($expr instanceof String_ || ($expr instanceof ClassConstFetch && $expr->class instanceof Name))
                && $this->configArray->className($expr) === $value;
        }

        return $expr instanceof ConstFetch && $this->getType($expr)->getConstantScalarValues() === [$value];
    }

    /**
     * Removes the obsolete property items of `$array` that hold their configured value, configured for an instance of
     * `$type`.
     *
     * @return bool Whether an item was removed.
     */
    private function removeObsolete(Array_ $array, Type $type): bool
    {
        $removed = false;

        foreach ($this->obsoleteProperties as $obsoleteProperty) {
            $item = $this->configArray->item($array, $obsoleteProperty->property);

            if (
                $item === null
                || !$this->hasValue($item->value, $obsoleteProperty->value)
                || !DeclaringClass::ofRemovedProperty($type, $obsoleteProperty->property, $obsoleteProperty->class)
            ) {
                continue;
            }

            $this->configArray->remove($array, $item);
            $removed = true;
        }

        return $removed;
    }
}
