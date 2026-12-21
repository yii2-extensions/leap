<?php

declare(strict_types=1);

namespace yii\leap\method;

/**
 * Describes an optional parameter that a newer Yii release appends to a framework method, for
 * {@see AddForwardedParameterRector}.
 */
final readonly class ForwardedParameter
{
    /**
     * @param string $class Class that declares the method, or trait whose users declare it.
     * @param string $method Method that gains the parameter.
     * @param int $position Number of parameters the method has before the release that adds the new one, which is
     * its position.
     * @param string $name Name of the new parameter, without `$`; its default value is `null`.
     */
    public function __construct(
        public string $class,
        public string $method,
        public int $position,
        public string $name,
    ) {}
}
