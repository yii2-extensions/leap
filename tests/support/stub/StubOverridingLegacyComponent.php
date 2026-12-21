<?php

declare(strict_types=1);

namespace yii\leap\tests\support\stub;

/**
 * Stub of an application subclass of the Yii 2.0.x shaped class that redeclares the removed members.
 */
final class StubOverridingLegacyComponent extends StubLegacyComponent
{
    public const REMOVED_CONSTANT = 2;

    public mixed $removedProperty = 'own';

    public function removedMethod(): string
    {
        return 'own';
    }
}
