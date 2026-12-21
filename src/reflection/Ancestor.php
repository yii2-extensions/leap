<?php

declare(strict_types=1);

namespace yii\leap\reflection;

use PHPStan\Reflection\ClassReflection;

use function in_array;

/**
 * Checks whether a class inherits members from a framework class or trait, so a rule changes a method declaration
 * only in classes whose declaration overrides the framework one.
 *
 * Both Yii 2.0.x and Yii 22.0 declare every class and trait that the rules pass, so the check gives the same result
 * whichever of them the analyzed project has installed.
 */
final class Ancestor
{
    /**
     * Returns whether `$class` extends `$ancestor`, or extends a class that uses the trait `$ancestor`.
     *
     * `$class` itself does not qualify: a class that declares a method of a trait it uses replaces the trait method
     * without a signature check.
     */
    public static function isInherited(ClassReflection $class, string $ancestor): bool
    {
        $parent = $class->getParentClass();

        return $parent !== null
            && (in_array($ancestor, $class->getParentClassesNames(), true) || $parent->hasTraitUse($ancestor));
    }

    /**
     * Returns whether the parent class of `$class` is `$ancestor` or a subclass of it, and inherits the method
     * `$method` from `$ancestor` or one of its parents.
     *
     * An application or extension class between them that declares the method itself disqualifies the parent, because
     * the method of `$class` then overrides that declaration instead of the framework one. `$ancestor` must declare or
     * inherit `$method`.
     */
    public static function parentInheritsMethod(ClassReflection $class, string $method, string $ancestor): bool
    {
        $parent = $class->getParentClass();

        if ($parent === null || !$parent->is($ancestor)) {
            return false;
        }

        // The declaring class lies on the chain of the parent, so it is `$ancestor` or a parent of it exactly when
        // `$ancestor` is not one of its parents.
        $declaringClass = $parent->getNativeMethod($method)->getDeclaringClass();

        return !in_array($ancestor, $declaringClass->getParentClassesNames(), true);
    }
}
