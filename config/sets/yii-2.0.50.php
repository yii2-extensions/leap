<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use yii\leap\name\ObjectToBaseObjectRector;

/**
 * Rector set adapting code to Yii 2.0.50, referenced by `yii\leap\LeapSetList::YII_2_0_50`.
 *
 * The rewrite needs `yii\base\BaseObject`, which exists since Yii 2.0.13, and remains valid on Yii 22.0.
 */
return static function (RectorConfig $rectorConfig): void {
    // Yii 2.0.50: the compatibility class `yii\base\Object` is removed; its subclasses must extend `BaseObject`.
    $rectorConfig->rule(ObjectToBaseObjectRector::class);
};
