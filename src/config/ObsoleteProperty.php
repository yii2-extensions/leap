<?php

declare(strict_types=1);

namespace yii\leap\config;

/**
 * Describes a property that Yii 22.0 removes, together with the value whose Yii 2.0.x behavior Yii 22.0 keeps, for
 * {@see RemoveObsoletePropertyRector}.
 */
final readonly class ObsoleteProperty
{
    /**
     * @param string $class Class that declares the property on Yii 2.0.x.
     * @param string $property Property that Yii 22.0 removes.
     * @param bool|string $value Value that behaves on Yii 2.0.x as Yii 22.0 does without the property; a string is
     * compared as a class name, so a leading backslash and `::class` constants match it.
     */
    public function __construct(public string $class, public string $property, public bool|string $value) {}
}
