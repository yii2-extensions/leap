<?php

declare(strict_types=1);

namespace yii\leap\tests\support\stub;

use BadMethodCallException;

/**
 * Stub of a framework root class that rejects unknown methods and properties, like `yii\base\BaseObject`.
 */
class StubBaseObject
{
    /**
     * @param array<mixed> $params
     */
    public function __call(string $name, array $params): mixed
    {
        throw new BadMethodCallException("Unknown method: $name.");
    }

    public function __set(string $name, mixed $value): void
    {
        throw new BadMethodCallException("Unknown property: $name.");
    }
}
