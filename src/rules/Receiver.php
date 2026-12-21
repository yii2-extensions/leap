<?php

declare(strict_types=1);

namespace yii\leap\rules;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticPropertyFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

use function strtolower;

/**
 * Resolves the types that the detection rules check against the framework classes: receivers of calls and fetches,
 * and classes named in static calls and callables.
 *
 * Yii 2.0.x does not autoload `Yii.php`, so a project may not know the class `Yii`. A name `Yii` that does not resolve
 * stands for `yii\BaseYii`, which `Yii` extends on every line, and a chain starting at `Yii::$app` is typed through
 * `yii\BaseYii::$app`. For the component ids of the `leap.componentClasses` parameter, `->id` and `->get('id')` on a
 * `yii\di\ServiceLocator` resolve to the assumed class when the analysis knows no concrete class for them.
 */
final readonly class Receiver
{
    public function __construct(private ReflectionProvider $reflectionProvider, private Registry $registry) {}

    /**
     * Returns `$class`, or `yii\BaseYii` for a name `Yii` that the analysis does not know.
     */
    public function className(string $class): string
    {
        return strtolower($class) === 'yii' && !$this->reflectionProvider->hasClass($class) ? 'yii\BaseYii' : $class;
    }

    /**
     * Returns the type of `$expr`, and the type of the class that the `leap.componentClasses` parameter assumes for
     * it, or `null` without an assumption.
     *
     * A rule proves a symbol on the analyzed type first and falls back to the assumed one, whose findings never
     * suggest a Rector set.
     *
     * @return array{Type, ObjectType|null}
     */
    public function ofExpr(Expr $expr, Scope $scope): array
    {
        $assumed = $this->assumedClass($expr, $scope);

        return [$this->type($expr, $scope), $assumed === null ? null : new ObjectType($assumed)];
    }

    /**
     * Returns the type of the class named by `$name`, with `self`, `static` and `parent` resolved in `$scope`.
     */
    public function ofName(Name $name, Scope $scope): ObjectType
    {
        return new ObjectType($this->className($scope->resolveName($name)));
    }

    /**
     * Returns the class assumed for a component fetched by `$expr`, or `null` when no assumption applies.
     */
    private function assumedClass(Expr $expr, Scope $scope): string|null
    {
        if (!$expr instanceof PropertyFetch && !$expr instanceof MethodCall) {
            return null;
        }

        $id = $this->componentId($expr);

        if ($id === null) {
            return null;
        }

        $class = $this->registry->componentClass($id);

        if (
            $class === null
            || !(new ObjectType('yii\di\ServiceLocator'))
                ->isSuperTypeOf(TypeCombinator::removeNull($this->type($expr->var, $scope)))
                ->yes()
        ) {
            return null;
        }

        foreach ($this->type($expr, $scope)->getObjectClassReflections() as $classReflection) {
            if (!$classReflection->isInterface()) {
                return null;
            }
        }

        return $class;
    }

    /**
     * Returns the component id that `$expr` fetches as `->id` or `->get('id')`, or `null` for another expression.
     */
    private function componentId(PropertyFetch|MethodCall $expr): string|null
    {
        if ($expr instanceof PropertyFetch) {
            return $expr->name instanceof Identifier ? $expr->name->name : null;
        }

        $argument = $expr->getArgs()[0] ?? null;

        return $expr->name instanceof Identifier
            && strtolower($expr->name->name) === 'get'
            && $argument?->value instanceof String_
            ? $argument->value->value
            : null;
    }

    /**
     * Returns `$expr` with a leading `Yii::$app` replaced by `yii\BaseYii::$app`, or `null` when the expression does
     * not start there or the analysis knows `Yii`.
     */
    private function rebase(Expr $expr): Expr|null
    {
        if ($expr instanceof StaticPropertyFetch) {
            return $expr->class instanceof Name
                && $this->className($expr->class->toString()) !== $expr->class->toString()
                ? new StaticPropertyFetch(new FullyQualified('yii\BaseYii'), $expr->name)
                : null;
        }

        if ($expr instanceof PropertyFetch) {
            $var = $this->rebase($expr->var);

            return $var === null ? null : new PropertyFetch($var, $expr->name);
        }

        if ($expr instanceof MethodCall) {
            $var = $this->rebase($expr->var);

            return $var === null ? null : new MethodCall($var, $expr->name, $expr->args);
        }

        return null;
    }

    private function type(Expr $expr, Scope $scope): Type
    {
        return $scope->getType($this->rebase($expr) ?? $expr);
    }
}
