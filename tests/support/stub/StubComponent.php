<?php

declare(strict_types=1);

namespace yii\leap\tests\support\stub;

/**
 * Stub of a framework class shaped like Yii 22.0: it no longer declares the members that the Yii 2.0.x version of
 * {@see StubLegacyComponent} declares.
 */
class StubComponent extends StubBaseObject
{
    public const KEPT_CONSTANT = 1;

    public function keptMethod(): string
    {
        return 'kept';
    }
}
