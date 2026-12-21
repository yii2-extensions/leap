<?php

declare(strict_types=1);

namespace yii\leap\method;

use InvalidArgumentException;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticPropertyFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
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
 * Renames calls to a deprecated alias method to the method that the alias delegates to with the same arguments.
 *
 * A call is renamed only when its receiver is provably an instance of the configured receiver type and every class of
 * the receiver inherits the alias from the configured declaring class. Receivers of unknown type, classes or
 * interfaces that declare the alias themselves, nullsafe calls and method declarations are left unchanged.
 *
 * The check gives the same result on Yii 2.0.x, which declares the alias, and on Yii 22.0, which removes it: there, a
 * class that is not the declaring class or a subclass of it, or that declares the alias or its own `__call()`, is left
 * unchanged.
 *
 * A receiver chain that starts at `Yii::$app` is typed through `yii\BaseYii::$app`, because Yii 2.0.x does not
 * autoload `Yii.php` and Rector cannot resolve the `Yii` class there.
 */
final class RenameAliasMethodRector extends AbstractRector implements ConfigurableRectorInterface, DocumentedRuleInterface
{
    /**
     * @var list<AliasMethodRename>
     */
    private array $aliasMethodRenames = [];

    /**
     * @param array<mixed> $configuration List of {@see AliasMethodRename} entries.
     *
     * @throws InvalidArgumentException if an entry is not an {@see AliasMethodRename} instance.
     */
    public function configure(array $configuration): void
    {
        $aliasMethodRenames = [];

        foreach ($configuration as $aliasMethodRename) {
            if (!$aliasMethodRename instanceof AliasMethodRename) {
                throw new InvalidArgumentException(
                    sprintf(
                        'Expected "%s" configuration entries, got "%s".',
                        AliasMethodRename::class,
                        get_debug_type($aliasMethodRename),
                    ),
                );
            }

            $aliasMethodRenames[] = $aliasMethodRename;
        }

        $this->aliasMethodRenames = $aliasMethodRenames;
    }

    public function getNodeTypes(): array
    {
        return [MethodCall::class];
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Rename calls to a deprecated alias method to the method it delegates to',
            [
                new ConfiguredCodeSample(
                    <<<'CODE_SAMPLE'
                    Yii::$app->cache->mget(['a', 'b']);
                    CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
                    Yii::$app->cache->multiGet(['a', 'b']);
                    CODE_SAMPLE,
                    [new AliasMethodRename('yii\caching\CacheInterface', 'yii\caching\Cache', 'mget', 'multiGet')],
                ),
            ],
        );
    }

    public function refactor(Node $node): Node|null
    {
        assert($node instanceof MethodCall);

        foreach ($this->aliasMethodRenames as $aliasMethodRename) {
            if (
                $this->isName($node->name, $aliasMethodRename->oldMethod)
                && $this->isAliasReceiver($node, $aliasMethodRename)
            ) {
                $node->name = new Identifier($aliasMethodRename->newMethod);

                return $node;
            }
        }

        return null;
    }

    /**
     * Returns whether the receiver of `$call` provably reaches the alias declared in the configured class.
     *
     * An interface that does not declare the alias qualifies, because every implementation of the receiver type
     * declares the target method and the framework implementations inherit the alias.
     */
    private function isAliasReceiver(MethodCall $call, AliasMethodRename $aliasMethodRename): bool
    {
        return DeclaringClass::isAliasReceiver(
            $this->resolveReceiverType($call),
            $aliasMethodRename->receiverType,
            $aliasMethodRename->oldMethod,
            $aliasMethodRename->declaringClass,
        );
    }

    /**
     * Returns `$expr` with a leading `Yii::$app` replaced by `yii\BaseYii::$app`, or `null` when the expression does
     * not start there.
     */
    private function rebaseOnBaseYii(Expr $expr): Expr|null
    {
        if ($expr instanceof StaticPropertyFetch) {
            return $expr->class instanceof Name && $this->isName($expr->class, 'Yii')
                ? new StaticPropertyFetch(new FullyQualified('yii\BaseYii'), $expr->name)
                : null;
        }

        if ($expr instanceof PropertyFetch) {
            $var = $this->rebaseOnBaseYii($expr->var);

            return $var === null ? null : new PropertyFetch($var, $expr->name);
        }

        if ($expr instanceof MethodCall) {
            $var = $this->rebaseOnBaseYii($expr->var);

            return $var === null ? null : new MethodCall($var, $expr->name, $expr->args);
        }

        return null;
    }

    private function resolveReceiverType(MethodCall $call): Type
    {
        $rebasedReceiver = $this->rebaseOnBaseYii($call->var);

        return $rebasedReceiver === null
            ? $this->getType($call->var)
            : ScopeFetcher::fetch($call)->getType($rebasedReceiver);
    }
}
