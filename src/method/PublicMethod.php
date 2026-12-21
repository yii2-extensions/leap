<?php

declare(strict_types=1);

namespace yii\leap\method;

/**
 * Describes a framework method that Yii 22.0 declares `public` while Yii 2.0.x declares it `protected`, for
 * {@see MakeOverridePublicRector}.
 */
final readonly class PublicMethod
{
    /**
     * @param string $class Class that declares the method.
     * @param string $method Method whose visibility Yii 22.0 widens to `public`.
     */
    public function __construct(public string $class, public string $method) {}
}
