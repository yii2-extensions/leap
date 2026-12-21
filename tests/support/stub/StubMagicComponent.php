<?php

declare(strict_types=1);

namespace yii\leap\tests\support\stub;

/**
 * Stub of an application subclass whose magic methods may handle the removed members.
 */
final class StubMagicComponent extends StubComponent
{
    /**
     * @param array<mixed> $params
     */
    public function __call(string $name, array $params): mixed
    {
        return $name;
    }

    public function __set(string $name, mixed $value): void {}
}
