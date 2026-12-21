<?php

declare(strict_types=1);

namespace yii\leap\rules;

/**
 * Represents the code positions at which a detection reports its symbol; each detection rule handles a fixed set.
 */
enum Context: string
{
    /**
     * Property assignment, including array element writes through the property.
     */
    case Assign = 'assign';

    /**
     * Instance method call `$object->method()`.
     */
    case Call = 'call';

    /**
     * Callable array `[Foo::class, 'method']` or `[$object, 'method']`, or callable string `'Foo::method'`.
     */
    case Callable = 'callable';

    /**
     * Type of a `catch` clause.
     */
    case Catch = 'catch';

    /**
     * Array configuring an object through a `class` or `__class` item.
     */
    case ClassConfig = 'classConfig';

    /**
     * Class name constant `Foo::class` outside a `class` item.
     */
    case ClassConstant = 'classConstant';

    /**
     * Value of the `class` or `__class` item of a configuration array.
     */
    case ClassItem = 'classItem';

    /**
     * String literal equal to the class name, outside a `class` item.
     */
    case ClassString = 'classString';

    /**
     * Component configuration without a `class` item under the `components` key, for the component ids that the
     * `leap.componentClasses` parameter maps to a class.
     */
    case ComponentConfig = 'componentConfig';

    /**
     * Validator configuration of the `rule` option of an `each` validator rule in a `rules()` method.
     */
    case EachRule = 'eachRule';

    /**
     * `extends` clause of a class or interface.
     */
    case Extends = 'extends';

    /**
     * Property read and any other use that is not an assignment.
     */
    case Fetch = 'fetch';

    /**
     * `implements` clause of a class.
     */
    case Implements = 'implements';

    /**
     * `use` import statement.
     */
    case Import = 'import';

    /**
     * Path of an `include` or `require` expression.
     */
    case Include = 'include';

    /**
     * `instanceof` check with a class name.
     */
    case Instanceof = 'instanceof';

    /**
     * Strict comparison of the method result with an integer.
     */
    case IntegerComparison = 'integerComparison';

    /**
     * Method declared by a class that extends or implements the framework type.
     */
    case MethodDeclaration = 'methodDeclaration';

    /**
     * `new Foo(...)` expression.
     */
    case New = 'new';

    /**
     * Configuration array passed as the first argument of `new Foo([...])`.
     */
    case NewConfig = 'newConfig';

    /**
     * Nullsafe method call `$object?->method()`.
     */
    case NullsafeCall = 'nullsafeCall';

    /**
     * Property declared by a class that extends the framework class, including promoted constructor parameters.
     */
    case PropertyDeclaration = 'propertyDeclaration';

    /**
     * Static method call, static property fetch or constant fetch other than `::class` through the class name.
     */
    case StaticAccess = 'staticAccess';

    /**
     * Static method call, including `parent::`, `self::`, `static::` and `$object::method()`.
     */
    case StaticCall = 'staticCall';

    /**
     * String literal other than an array key.
     */
    case Text = 'text';

    /**
     * Parameter, return or property type declaration.
     */
    case Type = 'type';

    /**
     * Validator rule array in the `rules()` method of a `yii\base\Model` subclass.
     */
    case ValidatorRule = 'validatorRule';
}
