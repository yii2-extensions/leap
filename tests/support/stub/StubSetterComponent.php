<?php

declare(strict_types=1);

namespace yii\leap\tests\support\stub;

/**
 * Stub of an application subclass that turns the removed property into a virtual property with a setter.
 */
final class StubSetterComponent extends StubComponent
{
    public function setRemovedProperty(mixed $value): void {}
}
