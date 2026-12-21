<?php

declare(strict_types=1);

namespace yii\leap\tests\support\stub;

/**
 * Stub of a framework class shaped like Yii 2.0.x: it still declares the members that Yii 22.0 removes.
 */
class StubLegacyComponent extends StubBaseObject
{
    public const REMOVED_CONSTANT = 1;

    public mixed $removedProperty = null;

    public function removedMethod(): string
    {
        return 'removed';
    }
}
