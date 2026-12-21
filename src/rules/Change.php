<?php

declare(strict_types=1);

namespace yii\leap\rules;

/**
 * Represents the kinds of upgrade change that the detection rules report; each value is the error identifier.
 */
enum Change: string
{
    /**
     * Code that depends on behavior a Yii release changes: the code keeps running, but its result or effect differs.
     */
    case ChangedBehavior = 'leap.changedBehavior';

    /**
     * A declaration that becomes incompatible with the signature a Yii release gives the framework member.
     */
    case ChangedSignature = 'leap.changedSignature';

    /**
     * A use of a member that a Yii release deprecates without removing it.
     */
    case DeprecatedMember = 'leap.deprecatedMember';

    /**
     * A member of an application class that a Yii release starts to declare, call or assign in the framework class.
     */
    case MemberCollision = 'leap.memberCollision';

    /**
     * A reference to a class that a Yii release deprecates and removes.
     */
    case RemovedClass = 'leap.removedClass';

    /**
     * A call, callable or override of a method that a Yii release deprecates and removes.
     */
    case RemovedMethod = 'leap.removedMethod';

    /**
     * A path alias, file, view or DSN that a Yii release deprecates and removes.
     */
    case RemovedPath = 'leap.removedPath';

    /**
     * An access, declaration or configuration option of a property that a Yii release deprecates and removes.
     */
    case RemovedProperty = 'leap.removedProperty';

    /**
     * Returns whether the change takes effect once, when the application crosses its release: a behavior,
     * signature or collision that code running on that release has already met. Deprecations and removals do not,
     * because the deprecated code keeps waiting for its removal.
     */
    public function appliesOnce(): bool
    {
        return match ($this) {
            self::ChangedBehavior, self::ChangedSignature, self::MemberCollision => true,
            default => false,
        };
    }
}
