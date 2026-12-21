<?php

declare(strict_types=1);

namespace yii\leap\reflection;

use Closure;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

use function in_array;

/**
 * Checks which class declares a member that a type exposes, so a rule rewrites a call or fetch only when it reaches
 * the framework implementation that the rewrite reproduces.
 *
 * Every check removes `null` from the type first, because a call on `null` fails the same way before and after a
 * rewrite. A type with no known class, such as `mixed`, `object` or a union with a non-object type, never qualifies.
 *
 * The `ofRemoved*()` checks are for members that Yii 2.0.x declares and Yii 22.0 removes. They give the same result
 * whichever of the two lines the analyzed project has installed: a member that Yii 2.0.x declares must resolve to the
 * framework declaration, and a member that no class declares, as on Yii 22.0, qualifies only when no class below the
 * framework class could handle it through a magic method or a setter instead.
 */
final class DeclaringClass
{
    /**
     * Returns whether `$classReflection` is `$class` or a subclass of it that reaches the framework implementation of
     * the method `$method`, or the framework failure for it.
     *
     * A declared method must resolve to the declaration in `$class`. Without a declaration, `__call()`, if any, must be
     * declared by `$class` or one of its parents, which reject the call; a class below `$class` that declares
     * `__call()` may handle the method itself.
     */
    public static function inheritsRemovedMethod(ClassReflection $classReflection, string $method, string $class): bool
    {
        if (!self::isClassOrSubclass($classReflection, $class)) {
            return false;
        }

        return $classReflection->hasNativeMethod($method)
            ? $classReflection->getNativeMethod($method)->getDeclaringClass()->getName() === $class
            : self::isFrameworkMagicMethod($classReflection, '__call', $class);
    }

    /**
     * Returns whether every class of `$type`, a subtype of `$receiverType`, provably reaches the alias method `$alias`
     * that `$declaringClass` declares.
     *
     * A class must satisfy {@see inheritsRemovedMethod()}. An interface that does not declare the alias qualifies,
     * because every implementation of the receiver type declares the target method of the alias and the framework
     * implementations inherit the alias.
     */
    public static function isAliasReceiver(Type $type, string $receiverType, string $alias, string $declaringClass): bool
    {
        $type = TypeCombinator::removeNull($type);

        if (!(new ObjectType($receiverType))->isSuperTypeOf($type)->yes()) {
            return false;
        }

        foreach ($type->getObjectClassReflections() as $classReflection) {
            $isAliasReceiver = $classReflection->isInterface()
                ? !$classReflection->hasNativeMethod($alias)
                : self::inheritsRemovedMethod($classReflection, $alias, $declaringClass);

            if (!$isAliasReceiver) {
                return false;
            }
        }

        return true;
    }

    /**
     * Returns whether every class of `$type` resolves the method `$method` to the declaration in `$class`.
     *
     * A subclass or an interface that declares the method itself does not qualify, because it may give the method
     * another behavior.
     */
    public static function ofMethod(Type $type, string $method, string $class): bool
    {
        return self::all(
            $type,
            static fn(ClassReflection $classReflection): bool => $classReflection->hasNativeMethod($method)
                && $classReflection->getNativeMethod($method)->getDeclaringClass()->getName() === $class,
        );
    }

    /**
     * Returns whether every class of `$type` is `$class` or a subclass of it that either does not have the constant
     * `$constant` or resolves it to the declaration in `$class`.
     *
     * A class that declares the constant itself never qualifies.
     */
    public static function ofRemovedConstant(Type $type, string $constant, string $class): bool
    {
        return self::all(
            $type,
            static fn(ClassReflection $classReflection): bool => self::isClassOrSubclass($classReflection, $class)
                && (
                    !$classReflection->hasConstant($constant)
                    || $classReflection->getConstant($constant)->getDeclaringClass()->getName() === $class
                ),
        );
    }

    /**
     * Returns whether every class of `$type` satisfies {@see inheritsRemovedMethod()}.
     */
    public static function ofRemovedMethod(Type $type, string $method, string $class): bool
    {
        return self::all(
            $type,
            static fn(ClassReflection $classReflection): bool => self::inheritsRemovedMethod(
                $classReflection,
                $method,
                $class,
            ),
        );
    }

    /**
     * Returns whether every class of `$type` is `$class` or a subclass of it that reaches the framework handling of
     * the property `$property` when it is configured or assigned.
     *
     * A declared native property must resolve to the declaration in `$class`. Without a declaration, the class must
     * not declare a `set` method for the property, which `yii\base\BaseObject::__set()` would call, and `__set()`, if
     * any, must be declared by `$class` or one of its parents.
     */
    public static function ofRemovedProperty(Type $type, string $property, string $class): bool
    {
        return self::all(
            $type,
            static function (ClassReflection $classReflection) use ($property, $class): bool {
                if (!self::isClassOrSubclass($classReflection, $class)) {
                    return false;
                }

                if ($classReflection->hasNativeProperty($property)) {
                    return $classReflection->getNativeProperty($property)->getDeclaringClass()->getName() === $class;
                }

                return !$classReflection->hasNativeMethod('set' . $property)
                    && self::isFrameworkMagicMethod($classReflection, '__set', $class);
            },
        );
    }

    /**
     * Returns whether `$type` without `null` has known classes and all of them satisfy `$predicate`.
     *
     * @param Closure(ClassReflection): bool $predicate
     */
    private static function all(Type $type, Closure $predicate): bool
    {
        $classReflections = TypeCombinator::removeNull($type)->getObjectClassReflections();

        if ($classReflections === []) {
            return false;
        }

        foreach ($classReflections as $classReflection) {
            if (!$predicate($classReflection)) {
                return false;
            }
        }

        return true;
    }

    private static function isClassOrSubclass(ClassReflection $classReflection, string $class): bool
    {
        return $classReflection->getName() === $class
            || in_array($class, $classReflection->getParentClassesNames(), true);
    }

    /**
     * Returns whether `$classReflection`, which is `$class` or a subclass of it, either lacks `$magicMethod` or
     * inherits it from `$class` or one of its parents.
     *
     * The declaring class lies on the same inheritance chain as `$class`, so it is `$class` or a parent of it exactly
     * when `$class` is not one of its parents.
     */
    private static function isFrameworkMagicMethod(
        ClassReflection $classReflection,
        string $magicMethod,
        string $class,
    ): bool {
        if (!$classReflection->hasNativeMethod($magicMethod)) {
            return true;
        }

        $declaringClass = $classReflection->getNativeMethod($magicMethod)->getDeclaringClass();

        return !in_array($class, $declaringClass->getParentClassesNames(), true);
    }
}
