<?php

declare(strict_types=1);

namespace yii\leap\constant;

/**
 * Describes a class constant that Yii 22.0 removes and the value it holds on Yii 2.0.x, for
 * {@see InlineRemovedClassConstantRector}.
 */
final readonly class RemovedClassConstant
{
    /**
     * @param string $class Class that declares the constant on Yii 2.0.x.
     * @param string $constant Constant that Yii 22.0 removes.
     * @param int|string $value Value of the constant on Yii 2.0.x.
     */
    public function __construct(public string $class, public string $constant, public int|string $value) {}
}
