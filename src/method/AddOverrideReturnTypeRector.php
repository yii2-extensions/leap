<?php

declare(strict_types=1);

namespace yii\leap\method;

use InvalidArgumentException;
use PhpParser\Node;
use PhpParser\Node\ComplexType;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Throw_;
use PhpParser\Node\Expr\Yield_;
use PhpParser\Node\Expr\YieldFrom;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Return_;
use PHPStan\Php\PhpVersion;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Type\NativeTypePosition;
use PHPStan\Type\StringType;
use PHPStan\Type\Type;
use PHPStan\Type\VerbosityLevel;
use Rector\Contract\Rector\ConfigurableRectorInterface;
use Rector\PhpParser\Node\BetterNodeFinder;
use Rector\Rector\AbstractRector;
use Rector\RuleDoc\CodeSample\ConfiguredCodeSample;
use Rector\RuleDoc\Contract\DocumentedRuleInterface;
use Rector\RuleDoc\RuleDefinition;
use Rector\TypeDeclaration\ValueObject\AddReturnTypeDeclaration;
use yii\leap\reflection\Ancestor;

use function assert;
use function end;
use function get_debug_type;
use function sprintf;

/**
 * Adds the native return type that Yii 22.0 declares on a framework method to the overrides of that method, where it
 * provably holds.
 *
 * On Yii 22.0 an override without the return type is a fatal error. A type is added to a method without a return type
 * in a subclass of the configured class only when the method body proves that every call returns a value of the type:
 *
 * - the last statement of the body is a `return` with a value or a `throw`, so the method cannot end without
 *   returning;
 * - the body contains no `yield`;
 * - every `return` has a value whose native type is a subtype of the type, or returns `parent::` of the same method
 *   when that call reaches the framework method, which Yii 22.0 declares with the type.
 *
 * A `void` type is added instead when the body contains no `yield` and no `return` with a value, which includes a
 * method without a body.
 *
 * Native types are used instead of PHPDoc types, so a documented but unenforced type does not count. Any other method
 * is left unchanged, including overrides that already declare a return type. The type is written for PHP 8.3, the
 * minimum of Yii 22.0. The class hierarchy is checked through reflection of classes that both Yii 2.0.x and Yii 22.0
 * declare.
 */
final class AddOverrideReturnTypeRector extends AbstractRector implements ConfigurableRectorInterface, DocumentedRuleInterface
{
    /**
     * Yii 22.0 requires PHP 8.3, so the added types use its syntax whatever PHP version Rector targets.
     */
    private const int PHP_VERSION_ID = 80300;

    /**
     * @var list<AddReturnTypeDeclaration>
     */
    private array $returnTypes = [];

    public function __construct(private readonly BetterNodeFinder $betterNodeFinder) {}

    /**
     * @param array<mixed> $configuration List of {@see AddReturnTypeDeclaration} entries whose type has a native
     * declaration.
     *
     * @throws InvalidArgumentException if an entry is not an {@see AddReturnTypeDeclaration} instance, or its type has
     * no native return type declaration on PHP 8.3, such as an implicit `mixed`.
     */
    public function configure(array $configuration): void
    {
        $returnTypes = [];

        foreach ($configuration as $returnType) {
            if (!$returnType instanceof AddReturnTypeDeclaration) {
                throw new InvalidArgumentException(
                    sprintf(
                        'Expected "%s" configuration entries, got "%s".',
                        AddReturnTypeDeclaration::class,
                        get_debug_type($returnType),
                    ),
                );
            }

            $this->nativeReturnType($returnType->getReturnType());

            $returnTypes[] = $returnType;
        }

        $this->returnTypes = $returnTypes;
    }

    public function getNodeTypes(): array
    {
        return [Class_::class];
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Add the native return type that Yii 22.0 declares to overrides that provably return it',
            [
                new ConfiguredCodeSample(
                    <<<'CODE_SAMPLE'
                    class Post extends \yii\db\ActiveRecord
                    {
                        public static function className()
                        {
                            return 'app\models\Post';
                        }
                    }
                    CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
                    class Post extends \yii\db\ActiveRecord
                    {
                        public static function className(): string
                        {
                            return 'app\models\Post';
                        }
                    }
                    CODE_SAMPLE,
                    [new AddReturnTypeDeclaration('yii\base\BaseObject', 'className', new StringType())],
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
            foreach ($this->returnTypes as $returnType) {
                if (
                    $classMethod->returnType !== null
                    || !$this->isName($classMethod, $returnType->getMethod())
                    || !Ancestor::isInherited($classReflection, $returnType->getClass())
                    || !$this->returnsOnly($classMethod, $returnType, $classReflection)
                ) {
                    continue;
                }

                $classMethod->returnType = $this->nativeReturnType($returnType->getReturnType());
                $changed = true;
            }
        }

        return $changed ? $node : null;
    }

    /**
     * Returns the native return type declaration of `$type` on PHP 8.3.
     *
     * @throws InvalidArgumentException if `$type` has no native return type declaration.
     */
    private function nativeReturnType(Type $type): ComplexType|Identifier|Name
    {
        $typeNode = $type->toNativePhpTypeNode(NativeTypePosition::returnType(new PhpVersion(self::PHP_VERSION_ID)));

        if ($typeNode === null) {
            throw new InvalidArgumentException(
                sprintf(
                    'Expected a type with a native return type declaration, got "%s".',
                    $type->describe(VerbosityLevel::typeOnly()),
                ),
            );
        }

        return $typeNode;
    }

    /**
     * Returns whether every way out of `$classMethod`, an override of the method `$method`, returns a value of `$type`
     * or throws; for a `void` type, whether no way out returns a value.
     */
    private function returnsOnly(
        ClassMethod $classMethod,
        AddReturnTypeDeclaration $returnType,
        ClassReflection $classReflection,
    ): bool {
        $type = $returnType->getReturnType();

        if ($this->betterNodeFinder->hasInstancesOfInFunctionLikeScoped($classMethod, [Yield_::class, YieldFrom::class])) {
            return false;
        }

        $returns = $this->betterNodeFinder->findReturnsScoped($classMethod);

        if ($type->isVoid()->yes()) {
            foreach ($returns as $return) {
                if ($return->expr !== null) {
                    return false;
                }
            }

            return true;
        }

        $stmts = $classMethod->stmts ?? [];
        $lastStmt = end($stmts);

        if (
            !$lastStmt instanceof Return_
            && !($lastStmt instanceof Expression && $lastStmt->expr instanceof Throw_)
        ) {
            return false;
        }

        foreach ($returns as $return) {
            if ($return->expr === null || !$this->returnsValueOf($return->expr, $returnType, $classReflection)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Returns whether `$expr` provably evaluates to a value of the type of `$returnType` in an override of its method
     * declared by the class `$classReflection`.
     *
     * A `parent::` call of the method counts when it reaches the framework method, which Yii 22.0 declares with the
     * type: no class between `$classReflection` and the configured class declares the method. Creating a callable
     * with `parent::method(...)` is not a call.
     */
    private function returnsValueOf(
        Expr $expr,
        AddReturnTypeDeclaration $returnType,
        ClassReflection $classReflection,
    ): bool {
        if (
            $expr instanceof StaticCall
            && !$expr->isFirstClassCallable()
            && $expr->class instanceof Name
            && $expr->class->toLowerString() === 'parent'
            && $this->isName($expr->name, $returnType->getMethod())
            && Ancestor::parentInheritsMethod($classReflection, $returnType->getMethod(), $returnType->getClass())
        ) {
            return true;
        }

        return $returnType->getReturnType()->isSuperTypeOf($this->getNativeType($expr))->yes();
    }
}
