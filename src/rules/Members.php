<?php

declare(strict_types=1);

namespace yii\leap\rules;

use Closure;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use yii\leap\reflection\DeclaringClass;

use function assert;

/**
 * Proves that a type reaches the framework member of a detection, so a finding is reported only for the framework
 * symbol, whichever Yii line the analyzed project has installed.
 *
 * A type without a known class, such as `mixed`, `object` or a union with a non-object type, never qualifies; `null`
 * is removed first.
 */
final class Members
{
    /**
     * Returns whether every class of `$type` reaches the method of `$detection`.
     *
     * A removed method must satisfy {@see DeclaringClass::ofRemovedMethod()}, or {@see DeclaringClass::isAliasReceiver()}
     * when the detection accepts an interface receiver, and a class must not inherit `__call()` or `__callStatic()`
     * from a class below the detection class, which would handle the call once the method is gone. A method of
     * {@see Detection::$declaredBy} must be declared by that class, on a subclass of the detection class.
     */
    public static function reachesMethod(Type $type, Detection $detection): bool
    {
        $declaredBy = $detection->declaredBy;

        if ($declaredBy === null) {
            return (
                $detection->receiver === null
                    ? DeclaringClass::ofRemovedMethod($type, $detection->member, $detection->class)
                    : DeclaringClass::isAliasReceiver($type, $detection->receiver, $detection->member, $detection->class)
            ) && self::all(
                $type,
                static fn(ClassReflection $classReflection): bool => $classReflection->isInterface()
                    || self::inheritsFrameworkMagic($classReflection, $detection->class, ['__call', '__callStatic']),
            );
        }

        return self::all(
            $type,
            static fn(ClassReflection $classReflection): bool => $classReflection->is($detection->class)
                && $classReflection->hasNativeMethod($detection->member)
                && $classReflection->getNativeMethod($detection->member)->getDeclaringClass()->getName() === $declaredBy,
        );
    }

    /**
     * Returns whether every class of `$type` satisfies {@see reachesPropertyOf()}.
     */
    public static function reachesProperty(Type $type, Detection $detection): bool
    {
        return self::all(
            $type,
            static fn(ClassReflection $classReflection): bool => self::reachesPropertyOf($classReflection, $detection),
        );
    }

    /**
     * Returns whether `$classReflection` is the detection class or a subclass of it that reaches the framework
     * handling of the property of `$detection`.
     *
     * A declared native property must resolve to the declaration in {@see Detection::$declaredBy}, or in the detection
     * class without one. For a property that a release removes (no {@see Detection::$declaredBy}), the getter, the
     * setter, `__get()` and `__set()`, if any, must also be declared by the detection class or one of its parents: a
     * class below it would handle the property itself once the native one is gone, so the result is the same whether
     * the installed framework declares the property or not.
     */
    public static function reachesPropertyOf(ClassReflection $classReflection, Detection $detection): bool
    {
        $property = $detection->member;

        if (
            !$classReflection->is($detection->class)
            || $classReflection->hasNativeProperty($property)
            && $classReflection->getNativeProperty($property)->getDeclaringClass()->getName()
                !== ($detection->declaredBy ?? $detection->class)
        ) {
            return false;
        }

        if ($detection->declaredBy !== null) {
            return true;
        }

        return self::inheritsFrameworkMagic(
            $classReflection,
            $detection->class,
            ["get$property", "set$property", '__get', '__set'],
        );
    }

    /**
     * Returns whether `$type` without `null` has known classes and all of them satisfy `$predicate`.
     *
     * @param \Closure(ClassReflection): bool $predicate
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

    /**
     * Returns whether `$classReflection`, the class `$class` or a subclass of it, declares none of `$methods` below
     * `$class`: each one is absent or declared by `$class` or one of its parents.
     *
     * @param list<string> $methods
     */
    private static function inheritsFrameworkMagic(
        ClassReflection $classReflection,
        string $class,
        array $methods,
    ): bool {
        $frameworkClass = $classReflection->getAncestorWithClassName($class);

        assert($frameworkClass !== null);

        foreach ($methods as $method) {
            if (
                $classReflection->hasNativeMethod($method)
                && !$frameworkClass->is($classReflection->getNativeMethod($method)->getDeclaringClass()->getName())
            ) {
                return false;
            }
        }

        return true;
    }
}
