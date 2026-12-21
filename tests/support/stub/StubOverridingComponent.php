<?php

declare(strict_types=1);

namespace yii\leap\tests\support\stub;

/**
 * Stub of an application subclass that declares the removed members itself.
 */
final class StubOverridingComponent extends StubComponent
{
    public const int REMOVED_CONSTANT = 2;

    public mixed $removedProperty = null;

    public function removedMethod(): string
    {
        return 'own';
    }
}
