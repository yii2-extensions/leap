<?php

declare(strict_types=1);

namespace yii\leap\config;

/**
 * Describes a deprecated property whose value the framework ignores, for {@see RemoveIgnoredPropertyRector}.
 */
final readonly class IgnoredProperty
{
    /**
     * @param string $class Class that declares the property.
     * @param string $property Property that the framework no longer reads.
     */
    public function __construct(public string $class, public string $property) {}
}
