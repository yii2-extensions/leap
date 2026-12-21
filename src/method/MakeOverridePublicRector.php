<?php

declare(strict_types=1);

namespace yii\leap\method;

use InvalidArgumentException;
use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use Rector\Contract\Rector\ConfigurableRectorInterface;
use Rector\Privatization\NodeManipulator\VisibilityManipulator;
use Rector\Rector\AbstractRector;
use Rector\RuleDoc\CodeSample\ConfiguredCodeSample;
use Rector\RuleDoc\Contract\DocumentedRuleInterface;
use Rector\RuleDoc\RuleDefinition;
use yii\leap\reflection\Ancestor;

use function assert;
use function get_debug_type;
use function sprintf;

/**
 * Makes `public` the `protected` overrides of a framework method that Yii 22.0 declares `public`.
 *
 * On Yii 22.0 an override that keeps the `protected` visibility of Yii 2.0.x is a fatal error. The rule changes every
 * `protected` declaration of the method in a subclass of the configured class, at any depth, and leaves other
 * modifiers unchanged. Stock `ChangeMethodVisibilityRector` only changes direct subclasses. The class hierarchy is
 * checked through reflection of classes that both Yii 2.0.x and Yii 22.0 declare.
 */
final class MakeOverridePublicRector extends AbstractRector implements ConfigurableRectorInterface, DocumentedRuleInterface
{
    /**
     * @var list<PublicMethod>
     */
    private array $publicMethods = [];

    public function __construct(private readonly VisibilityManipulator $visibilityManipulator) {}

    /**
     * @param array<mixed> $configuration List of {@see PublicMethod} entries.
     *
     * @throws InvalidArgumentException if an entry is not a {@see PublicMethod} instance.
     */
    public function configure(array $configuration): void
    {
        $publicMethods = [];

        foreach ($configuration as $publicMethod) {
            if (!$publicMethod instanceof PublicMethod) {
                throw new InvalidArgumentException(
                    sprintf(
                        'Expected "%s" configuration entries, got "%s".',
                        PublicMethod::class,
                        get_debug_type($publicMethod),
                    ),
                );
            }

            $publicMethods[] = $publicMethod;
        }

        $this->publicMethods = $publicMethods;
    }

    public function getNodeTypes(): array
    {
        return [Class_::class];
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Make public the protected overrides of a framework method that Yii 22.0 declares public',
            [
                new ConfiguredCodeSample(
                    <<<'CODE_SAMPLE'
                    class AppCaptcha extends \yii\captcha\Captcha
                    {
                        protected function getClientOptions()
                        {
                            return ['refreshUrl' => '/site/captcha'];
                        }
                    }
                    CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
                    class AppCaptcha extends \yii\captcha\Captcha
                    {
                        public function getClientOptions()
                        {
                            return ['refreshUrl' => '/site/captcha'];
                        }
                    }
                    CODE_SAMPLE,
                    [new PublicMethod('yii\captcha\Captcha', 'getClientOptions')],
                ),
            ],
        );
    }

    public function refactor(Node $node): Class_|null
    {
        assert($node instanceof Class_);

        $classReflection = $this->fetchClassLikeReflection($node);

        if ($classReflection === null) {
            return null;
        }

        $changed = false;

        foreach ($node->getMethods() as $classMethod) {
            foreach ($this->publicMethods as $publicMethod) {
                if (
                    $classMethod->isProtected()
                    && $this->isName($classMethod, $publicMethod->method)
                    && Ancestor::isInherited($classReflection, $publicMethod->class)
                ) {
                    $this->visibilityManipulator->makePublic($classMethod);
                    $changed = true;
                }
            }
        }

        return $changed ? $node : null;
    }
}
