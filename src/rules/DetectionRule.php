<?php

declare(strict_types=1);

namespace yii\leap\rules;

use PHPStan\Reflection\ReflectionProvider;

/**
 * Provides the registry and the receiver resolution to the detection rules.
 */
abstract class DetectionRule
{
    /**
     * Resolves receiver and class types.
     */
    protected readonly Receiver $receiver;

    /**
     * @param Registry $registry Detections active for the target Yii version.
     * @param ReflectionProvider $reflectionProvider Class reflection of the analyzed project.
     */
    public function __construct(
        protected readonly Registry $registry,
        protected readonly ReflectionProvider $reflectionProvider,
    ) {
        $this->receiver = new Receiver($reflectionProvider, $registry);
    }
}
